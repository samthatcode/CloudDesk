<?php

namespace App\Models;

use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'domain',
        'logo_path',
        'status',
        'timezone',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_user')
            ->withPivot(['status', 'invitation_token', 'invited_by', 'invited_at', 'joined_at'])
            ->withTimestamps();
    }

    /** @return HasMany<OrganizationUser, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationUser::class);
    }

    /** @return HasMany<Department, $this> */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /** @return HasMany<Customer, $this> */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /** @return HasMany<Category, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /** @return HasMany<Tag, $this> */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** @return HasMany<KnowledgeBaseArticle, $this> */
    public function knowledgeBaseArticles(): HasMany
    {
        return $this->hasMany(KnowledgeBaseArticle::class);
    }

    /**
     * Resolve the tenant whose subdomain ({slug}.{central_domain}) this request's host
     * matches — the landlord/tenant login model: a subdomain picks the organization
     * directly from the URL instead of a post-login org picker. Returns null for the
     * central domain itself and its reserved labels (app/api/www), or any host that
     * isn't a direct subdomain of it (nested, or an unrelated domain/localhost in dev) —
     * callers fall back to session-based organization resolution in that case.
     */
    public static function resolveFromHost(string $host): ?self
    {
        $central = config('app.central_domain');

        if (! $central || ! str_ends_with($host, ".{$central}")) {
            return null;
        }

        $subdomain = substr($host, 0, -(strlen($central) + 1));

        if ($subdomain === '' || str_contains($subdomain, '.') || in_array($subdomain, ['app', 'api', 'www'], true)) {
            return null;
        }

        return static::where('slug', $subdomain)->first();
    }

    /**
     * This organization's own frontend URL — its subdomain when CENTRAL_DOMAIN is configured,
     * the plain frontend URL otherwise (e.g. in tests, or if the feature is off). Used for links
     * that should land the visitor already "in" this org, like an invite or a customer magic link.
     */
    public function tenantUrl(string $path = ''): string
    {
        $frontend = parse_url(config('app.frontend_url'));
        $central = config('app.central_domain');

        $host = $central ? "{$this->slug}.{$central}" : $frontend['host'];
        $port = isset($frontend['port']) ? ":{$frontend['port']}" : '';

        return "{$frontend['scheme']}://{$host}{$port}{$path}";
    }

    /**
     * Atomically allocate the next ticket display number for this organization. Must be
     * called inside the same transaction that inserts the ticket row: locks this organization's
     * own row (always present, even for the very first ticket) rather than locking the
     * tickets table, which would have nothing to lock yet for a brand new org.
     */
    public function allocateNextTicketNumber(): int
    {
        $locked = static::query()->whereKey($this->id)->lockForUpdate()->first();

        $number = $locked->next_ticket_number;

        $locked->increment('next_ticket_number');

        return $number;
    }
}
