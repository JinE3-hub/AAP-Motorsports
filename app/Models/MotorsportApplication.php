<?php

namespace App\Models;

use App\Casts\CentralEncrypted;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MotorsportApplication extends Model
{
    public const STATUS_PENDING_OTP = 'pending_otp';

    public const STATUS_OTP_VERIFIED = 'otp_verified';

    public const STATUS_LICENSED = 'licensed';

    /** Route pattern for both MS261228000001 and the older MS-261220-ABCDEF. */
    public const REFERENCE_PATTERN = 'MS(?:-\d{6}-[A-Z0-9]{6}|\d{12})';

    private const REFERENCE_ATTEMPTS = 5;

    protected $table = 'motorsports_applications';

    protected $primaryKey = 'application_id';

    protected $fillable = [
        'event_id',
        'id_photo_path',
        'last_name',
        'first_name',
        'middle_name',
        'nickname',
        'address',
        'mobile_no',
        'email',
        'birthdate',
        'birthplace',
        'discipline_type_id',
        'discipline_name',
        'discipline_category',
        'prize_amount',
        'round',
        'status',
        'license_no',
        'license_token',
        'license_issued_at',
        'submitted_ip',
        'declarations_accepted_at',
    ];

    protected $casts = [
        'last_name' => CentralEncrypted::class,
        'first_name' => CentralEncrypted::class,
        'middle_name' => CentralEncrypted::class,
        'nickname' => CentralEncrypted::class,
        'address' => CentralEncrypted::class,
        'mobile_no' => CentralEncrypted::class,
        'email' => CentralEncrypted::class,
        'birthdate' => CentralEncrypted::class,
        'birthplace' => CentralEncrypted::class,
        'prize_amount' => 'decimal:2',
        'license_issued_at' => 'datetime',
        'declarations_accepted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $application) {
            $application->reference_no ??= self::nextReferenceNo();
            $application->status ??= self::STATUS_PENDING_OTP;
        });
    }

    /** Two applicants filing at once can draw the same next reference no.; the one that loses takes the next. */
    public static function createWithReferenceNo(array $attributes): self
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return self::create($attributes);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= self::REFERENCE_ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }

    /**
     * MS + the filing date (YYMMDD) + a series that runs on across days: MS261228000001, MS261229000002.
     * Older MS-YYMMDD-XXXXXX references don't count toward the series.
     */
    public static function nextReferenceNo(): string
    {
        $last = self::query()
            ->where('reference_no', 'like', 'MS%')
            ->where('reference_no', 'not like', 'MS-%')
            ->whereRaw('LENGTH(reference_no) = 14')
            ->max(DB::raw('CAST(SUBSTR(reference_no, 9) AS UNSIGNED)'));

        return 'MS'.now()->format('ymd').str_pad((string) ((int) $last + 1), 6, '0', STR_PAD_LEFT);
    }

    /**
     * The registration date + a series per event that runs on for its whole registration period:
     * "20261228-0001". Numbers issued as "2026/12/28 - 0001" still count toward the series;
     * older 6-digit license numbers don't.
     */
    private function nextLicenseNo(): string
    {
        $last = self::query()
            ->where('event_id', $this->event_id)
            ->where(fn ($query) => $query
                ->where('license_no', 'like', '________-____')
                ->orWhere('license_no', 'like', '____/__/__ - ____'))
            ->max(DB::raw('CAST(SUBSTR(license_no, -4) AS UNSIGNED)'));

        return ($this->created_at ?? now())->format('Ymd').'-'.str_pad((string) ((int) $last + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Issues the Day License once; calling it again keeps the first number and link. */
    public function issueLicense(): void
    {
        if ($this->license_token) {
            return;
        }

        DB::transaction(function () {
            // Locking the event makes licenses for it take their numbers one at a time.
            MotorsportEvent::withTrashed()->whereKey($this->event_id)->lockForUpdate()->first();

            if (self::whereKey($this->getKey())->whereNotNull('license_token')->exists()) {
                $this->refresh();

                return;
            }

            $this->update([
                'license_no' => $this->nextLicenseNo(),
                'license_token' => Str::random(40),
                'license_issued_at' => now(),
                'status' => self::STATUS_LICENSED,
            ]);
        });
    }

    public function isLicensed(): bool
    {
        return $this->status === self::STATUS_LICENSED && filled($this->license_token);
    }

    public function scopeByLicenseToken(Builder $query, string $token): Builder
    {
        return $query->where('license_token', $token);
    }

    /**
     * What a marshal's scan should say: a Day License covers the event's round, so it is valid from
     * its first to its last day, upcoming before, expired after, and invalid when not licensed or
     * the event was deleted.
     */
    public function licenseState(?CarbonInterface $on = null): string
    {
        if (! $this->isLicensed() || ! $this->event) {
            return 'invalid';
        }

        $today = ($on ?? now())->toDateString();

        return match (true) {
            $today < $this->event->starts_at->toDateString() => 'upcoming',
            $today > $this->event->ends_at->toDateString() => 'expired',
            default => 'valid',
        };
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }

    /** j••••@gmail.com */
    public function maskedEmail(): string
    {
        [$local, $domain] = array_pad(explode('@', (string) $this->email, 2), 2, '');

        return mb_substr($local, 0, 1).'••••@'.$domain;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(MotorsportEvent::class, 'event_id', 'event_id');
    }

    public const MOBILE_RULE = 'regex:/^(\+?63|0)?9\d{9}$/';

    /** Any accepted PH input (917…, 0917…, +63917…) to +639XXXXXXXXX. */
    public static function formatMobile(string $mobile): string
    {
        return '+63'.substr(preg_replace('/\D/', '', $mobile), -10);
    }

    /** +63 917 ••• 4567 */
    public function maskedMobile(): string
    {
        $digits = substr(preg_replace('/\D/', '', (string) $this->mobile_no), -10);

        return '+63 '.substr($digits, 0, 3).' ••• '.substr($digits, -4);
    }

    /** An unsaved application from a session draft, so the OTP page can show its details. */
    public static function fromDraft(array $draft): self
    {
        return (new self)->forceFill($draft['attributes']);
    }

    /** Whether this browser completed the application (only it may follow its reference no. to the license). */
    public function belongsToThisBrowser(): bool
    {
        return in_array((int) $this->application_id, array_map('intval', (array) session('ms_applications', [])), true);
    }

    public function getRouteKeyName(): string
    {
        return 'reference_no';
    }
}
