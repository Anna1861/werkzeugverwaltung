<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateUser extends Command
{
    protected $signature = 'app:create-user';

    protected $description = 'Benutzer anlegen (Name, Anmeldename, E-Mail, Rolle, Passwort)';

    public function handle(): int
    {
        $name = text(
            label: 'Name',
            required: 'Bitte einen Namen angeben.',
            validate: fn (string $value) => $this->validationError('name', $value),
        );

        $username = text(
            label: 'Anmeldename',
            default: Str::of($name)->lower()->ascii()->replaceMatches('/[^a-z0-9]+/', '.')->trim('.')->toString(),
            required: 'Bitte einen Anmeldenamen angeben.',
            validate: fn (string $value) => $this->validationError('username', $value),
            hint: 'Kleinbuchstaben, Ziffern, Punkt, Bindestrich, z. B. max.mustermann',
        );

        $email = text(
            label: 'E-Mail-Adresse',
            required: 'Bitte eine E-Mail-Adresse angeben.',
            validate: fn (string $value) => $this->validationError('email', $value),
        );

        $role = select(
            label: 'Rolle',
            options: collect(UserRole::cases())->mapWithKeys(fn (UserRole $role) => [$role->value => $role->label()])->all(),
            default: UserRole::Monteur->value,
        );

        $password = password(
            label: 'Passwort',
            required: 'Bitte ein Passwort angeben.',
            validate: fn (string $value) => $this->validationError('password', $value),
            hint: 'Mindestens 8 Zeichen.',
        );

        $confirmation = password(label: 'Passwort wiederholen', required: true);

        if ($password !== $confirmation) {
            $this->components->error('Die Passwörter stimmen nicht überein.');

            return self::FAILURE;
        }

        // Abschließende Prüfung aller Werte (auch bei nicht-interaktiver Eingabe).
        $validator = Validator::make(
            compact('name', 'username', 'email', 'role', 'password'),
            $this->rules() + ['role' => ['required', Rule::enum(UserRole::class)]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'username' => $username, 'email' => $email, 'password' => $password]);
        $user->role = UserRole::from($role);
        $user->email_verified_at = now();
        $user->save();

        $this->components->info("Benutzer {$user->username} ({$user->email}, {$user->role->label()}) wurde angelegt.");

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9][a-z0-9._-]*$/', Rule::unique(User::class)],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', Password::defaults()],
        ];
    }

    /**
     * Fehlermeldung für ein einzelnes Feld oder null (für Prompt-Validierung).
     */
    private function validationError(string $field, string $value): ?string
    {
        $validator = Validator::make([$field => $value], [$field => $this->rules()[$field]]);

        return $validator->fails() ? $validator->errors()->first($field) : null;
    }
}
