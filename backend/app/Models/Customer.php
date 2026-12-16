<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A Customer is never a User — no staff permissions, no organization membership row — but the
 * portal still needs to authenticate them as *someone*, so this implements Authenticatable
 * directly for the 'customer' guard (config/auth.php) rather than gaining a parallel identity
 * system. There's no password: the portal signs in via a one-time emailed link instead (see
 * PortalAuthController) — `login_token`/`login_token_expires_at` back that, not a credential.
 */
class Customer extends Model implements AuthenticatableContract
{
    /** @use HasFactory<CustomerFactory> */
    use Authenticatable, HasFactory;

    protected $fillable = [
        'organization_id',
        'name',
        'email',
        'phone',
        'company',
        'avatar_path',
        'metadata',
    ];

    protected $hidden = [
        'login_token',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'login_token_expires_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
