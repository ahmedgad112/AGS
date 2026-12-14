<?php

namespace App\Models;

use App\Enums\ContractParty;
use App\Enums\ContractStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Terms agreed with a client. Only a draft can be changed. The recorded acceptance says who agreed
 * and how; it is not a legal electronic signature.
 *
 * @property int $id
 * @property string|null $code
 * @property ContractParty $party_type
 * @property int|null $client_id
 * @property int|null $employee_id
 * @property int|null $partner_id
 * @property string|null $party_name
 * @property int|null $quotation_id
 * @property int|null $project_id
 * @property string $title
 * @property string $body
 * @property ContractStatus $status
 * @property string|null $accepted_name
 * @property Carbon|null $accepted_on
 * @property string|null $accepted_method
 * @property int|null $accepted_by
 * @property string|null $accepted_ip
 * @property string|null $cancel_reason
 */
class Contract extends Model
{
    use Auditable;

    /** @var list<string> */
    public const array METHODS = ['signed_paper', 'in_person', 'whatsapp', 'email', 'other'];

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'draft', 'party_type' => 'client'];

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class)->withTrashed();
    }

    /** The other side of the contract, whether or not they are recorded in the system. */
    public function partyName(): string
    {
        return (string) match ($this->party_type) {
            ContractParty::Client => $this->client?->name,
            ContractParty::Employee => $this->employee?->user->name ?? $this->party_name,
            ContractParty::Partner => $this->partner?->getAttribute('name') ?? $this->party_name,
        };
    }

    /**
     * Only the kinds of contract this person may see.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereIn('party_type', array_values(array_filter(
            ContractParty::cases(),
            fn (ContractParty $party): bool => self::allows($user, $party),
        )));
    }

    public static function allows(User $user, ContractParty $party): bool
    {
        $permission = $party->permission();

        return $permission === null || $user->can($permission->value);
    }

    /** @return BelongsTo<Quotation, $this> */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    /**
     * Files kept with the contract, such as one written and signed outside the platform.
     *
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => ContractStatus::class, 'party_type' => ContractParty::class, 'accepted_on' => 'date'];
    }
}
