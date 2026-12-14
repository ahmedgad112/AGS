<?php

namespace App\Models;

use App\Enums\ContractStatus;
use App\Models\Concerns\Auditable;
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
 * @property int $client_id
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

    protected $attributes = ['status' => 'draft'];

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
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
        return ['status' => ContractStatus::class, 'accepted_on' => 'date'];
    }
}
