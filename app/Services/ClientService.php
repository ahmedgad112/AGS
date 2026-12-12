<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class ClientService
{
    public function __construct(private AvatarService $avatars, private UserService $users) {}

    /**
     * The filters shared by the list and the export, so both show the same clients.
     *
     * @param  array{search?: string, type?: string, status?: string, source?: string, archived?: bool}  $filters
     * @return Builder<Client>
     */
    public function filtered(array $filters): Builder
    {
        $search = $filters['search'] ?? '';

        return Client::query()
            ->when($filters['archived'] ?? false, fn (Builder $query) => $query->onlyTrashed())
            ->when($filters['type'] ?? '', fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['status'] ?? '', fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['source'] ?? '', fn (Builder $query, string $source) => $query->where('source', $source))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search): void {
                foreach (['code', 'name', 'company', 'email', 'phone'] as $column) {
                    $query->orWhere($column, 'like', "%{$search}%");
                }
            }))
            ->latest('id');
    }

    /** @param  array<string, mixed>  $data */
    public function save(Client $client, array $data, ?UploadedFile $avatar): Client
    {
        return DB::transaction(function () use ($client, $data, $avatar): Client {
            $client->fill($data);

            if ($avatar) {
                $client->setAttribute('avatar_path', $this->avatars->replace($client->avatar_path, $avatar));
            }

            $emailChanged = $client->exists && $client->isDirty('email');
            $client->save();

            if ($client->code === null) {
                $client->update(['code' => sprintf('CLI-%05d', $client->id)]);
            }

            if ($emailChanged) {
                $this->moveLogin($client);
            }

            return $client;
        });
    }

    /** Create the portal account, or send its password link again. */
    public function invite(Client $client): void
    {
        if ($client->user) {
            Password::sendResetLink(['email' => $client->user->email]);

            return;
        }

        if ($client->email === null) {
            throw ValidationException::withMessages(['invite' => __('messages.clients.no_email')]);
        }

        // Attaching an existing account would hand its access to this client record.
        if (User::where('email', $client->email)->exists()) {
            throw ValidationException::withMessages(['invite' => __('messages.clients.email_has_account')]);
        }

        $user = $this->users->create([
            'name' => $client->name,
            'email' => $client->email,
            'roles' => [RoleName::Client->value],
            'is_active' => true,
        ]);

        $client->update(['user_id' => $user->id]);
    }

    public function archive(Client $client): void
    {
        DB::transaction(function () use ($client): void {
            if ($client->user && ! $client->user->isStaff()) {
                $client->user->forceFill(['is_active' => false])->save();
            }

            $client->delete();
        });
    }

    private function moveLogin(Client $client): void
    {
        $user = $client->user;

        // An account with staff access is managed from the Users screen only.
        if (! $user || $user->isStaff()) {
            return;
        }

        if (User::where('email', $client->email)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages(['email' => __('messages.clients.email_has_account')]);
        }

        $user->forceFill(['email' => $client->email, 'email_verified_at' => null])->save();
        $user->sendEmailVerificationNotification();
    }
}
