<?php

namespace App\Models;

use App\Casts\CentralEncrypted;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MotorsportApplication extends Model
{
    public const STATUS_PENDING_OTP = 'pending_otp';

    public const STATUS_OTP_VERIFIED = 'otp_verified';

    public const STATUS_LICENSED = 'licensed';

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
        'race_date',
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
        'race_date' => 'date',
        'license_issued_at' => 'datetime',
        'declarations_accepted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $application) {
            $application->reference_no ??= self::newReferenceNo();
            $application->status ??= self::STATUS_PENDING_OTP;
        });
    }

    public static function newReferenceNo(): string
    {
        do {
            $reference = 'MS-'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (self::where('reference_no', $reference)->exists());

        return $reference;
    }

    public static function newLicenseNo(): string
    {
        do {
            $licenseNo = (string) random_int(100000, 999999);
        } while (self::where('license_no', $licenseNo)->exists());

        return $licenseNo;
    }

    /** Issues the Day License once; calling it again keeps the first number and link. */
    public function issueLicense(): void
    {
        if ($this->license_token) {
            return;
        }

        $this->update([
            'license_no' => self::newLicenseNo(),
            'license_token' => Str::random(40),
            'license_issued_at' => now(),
            'status' => self::STATUS_LICENSED,
        ]);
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
     * What a marshal's scan should say: valid on the race date only, upcoming before it,
     * expired after it, invalid when not licensed or the event was deleted.
     */
    public function licenseState(?CarbonInterface $on = null): string
    {
        if (! $this->isLicensed() || ! $this->event) {
            return 'invalid';
        }

        $today = ($on ?? now())->toDateString();
        $raceDay = $this->race_date->toDateString();

        return match (true) {
            $today === $raceDay => 'valid',
            $today < $raceDay => 'upcoming',
            default => 'expired',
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

    /** +63 917 ••• 4567 */
    public function maskedMobile(): string
    {
        $digits = substr(preg_replace('/\D/', '', (string) $this->mobile_no), -10);

        return '+63 '.substr($digits, 0, 3).' ••• '.substr($digits, -4);
    }

    /** Whether this browser submitted the application (only it may verify the mobile). */
    public function belongsToThisBrowser(): bool
    {
        return in_array((int) $this->application_id, array_map('intval', (array) session('ms_applications', [])), true);
    }

    public function getRouteKeyName(): string
    {
        return 'reference_no';
    }
}
