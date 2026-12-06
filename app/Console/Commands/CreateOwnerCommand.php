<?php

namespace App\Console\Commands;

use App\Audit\AuditLogger;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator as ValidationValidator;
use Throwable;

/**
 * Create the first Owner account from the console.
 *
 * The spec has a bootstrap hole: only the Owner may create Managers, so no
 * in-app screen can create the first Owner. This command is the way in, and
 * it refuses to run once an active Owner account exists.
 */
#[Signature('tendaroder:create-owner {--name=} {--email=} {--telepon=} {--password=}')]
#[Description('Membuat akun Owner pertama / Creates the first Owner account')]
class CreateOwnerCommand extends Command
{
    /**
     * The bilingual copy of every validation failure, keyed by the rule key.
     *
     * @var array<string, array{id: string, en: string}>
     */
    private const COPY = [
        'nama.required' => ['id' => 'Nama wajib diisi', 'en' => 'The name is required'],
        'email.required' => ['id' => 'Email wajib diisi', 'en' => 'The email is required'],
        'email.email' => ['id' => 'Format email tidak valid', 'en' => 'The email format is invalid'],
        'email.unique' => ['id' => 'Email sudah terdaftar', 'en' => 'This email is already registered'],
        'telepon.required' => ['id' => 'Nomor telepon wajib diisi', 'en' => 'The phone number is required'],
        'telepon.unique' => ['id' => 'Nomor telepon sudah terdaftar', 'en' => 'This phone number is already registered'],
        'password.required' => ['id' => 'Password wajib diisi', 'en' => 'The password is required'],
        'password.min' => ['id' => 'Password minimal 8 karakter', 'en' => 'The password must be at least 8 characters'],
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->activeOwnerExists()) {
            $this->error('Gagal: sudah ada akun Owner dengan status aktif.');
            $this->line('Failed: an active Owner account already exists.');

            return self::FAILURE;
        }

        $details = $this->ownerDetails();

        $validator = Validator::make($details, $this->rules(), $this->messages());

        if ($validator->fails()) {
            $this->reportInvalidDetails($validator);

            return self::FAILURE;
        }

        try {
            // The account row and the audit row that records its creation
            // commit together or not at all. An Owner whose creation was
            // never audited would be a live account the refusal rule keeps
            // this command from repairing.
            DB::transaction(function () use ($details): void {
                $owner = User::create([
                    'nama' => $details['nama'],
                    'email' => $details['email'],
                    'telepon' => $details['telepon'],
                    // The model casts `password` to `hashed`, so the plaintext
                    // is hashed on its way into the database.
                    'password' => $details['password'],
                    'peran' => Role::Owner,
                    'status' => AccountStatus::Aktif,
                ]);

                // The new Owner is the actor of its own creation. The payload
                // holds the non-secret account facts only: the password never
                // reaches the audit log, neither in plaintext nor hashed.
                AuditLogger::record($owner, 'buat', 'akun', $owner->id, null, [
                    'nama' => $owner->nama,
                    'peran' => Role::Owner->value,
                    'status' => AccountStatus::Aktif->value,
                ]);
            });
        } catch (Throwable) {
            // The transaction rolled the account row back, so nothing was
            // created. The exception itself is not printed: a database error
            // message carries the insert bindings, and the hash with them.
            $this->error('Gagal: akun Owner tidak dapat dibuat.');
            $this->line('Failed: the Owner account could not be created.');

            return self::FAILURE;
        }

        $this->info('Akun Owner berhasil dibuat.');
        $this->line('The Owner account was created successfully.');

        return self::SUCCESS;
    }

    /**
     * Whether an active Owner account already exists.
     *
     * A `nonaktif` Owner does not block the command: an Owner account can be
     * revoked, and the business still needs an active Owner account.
     */
    private function activeOwnerExists(): bool
    {
        return User::query()
            ->where('peran', Role::Owner)
            ->where('status', AccountStatus::Aktif)
            ->exists();
    }

    /**
     * The account details, from the options, or from a prompt for each one
     * that is missing.
     *
     * @return array{nama: string, email: string, telepon: string, password: string}
     */
    private function ownerDetails(): array
    {
        $name = $this->option('name');
        $email = $this->option('email');
        $telepon = $this->option('telepon');
        $password = $this->option('password');

        $name = $this->filled($name)
            ? $name
            : $this->ask('Nama Owner / Owner name');
        $email = $this->filled($email)
            ? $email
            : $this->ask('Email Owner / Owner email');
        $telepon = $this->filled($telepon)
            ? $telepon
            : $this->ask('Nomor telepon Owner / Owner phone number');
        // The typed password is never echoed back to the terminal.
        $password = $this->filled($password)
            ? $password
            : $this->secret('Password Owner (minimal 8 karakter / at least 8 characters)');

        return [
            'nama' => trim((string) $name),
            // The email and the phone are normalised exactly as the
            // registration and sign-in flows normalise them, so the bootstrap
            // account and a later self-registered account cannot drift apart.
            'email' => Str::lower(trim((string) $email)),
            'telepon' => Str::of((string) $telepon)->replaceMatches('/[\s+\-()]/', '')->toString(),
            'password' => (string) $password,
        ];
    }

    /**
     * Whether an option carries a value.
     */
    private function filled(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }

    /**
     * The rules the account details must satisfy.
     *
     * @return array<string, list<mixed>>
     */
    private function rules(): array
    {
        return [
            'nama' => ['required', 'string'],
            'email' => ['required', 'email', 'unique:users'],
            'telepon' => ['required', 'string', 'unique:users'],
            'password' => ['required', 'string', Password::min(8)],
        ];
    }

    /**
     * The Indonesian validation copy, keyed by the rule key.
     *
     * @return array<string, string>
     */
    private function messages(): array
    {
        return array_map(
            fn (array $copy) => $copy['id'],
            self::COPY,
        );
    }

    /**
     * Report every failed field, the Indonesian line first and its English
     * companion beneath.
     */
    private function reportInvalidDetails(ValidationValidator $validator): void
    {
        $this->error('Data Owner tidak valid.');
        $this->line('The Owner data is invalid.');

        foreach ($validator->failed() as $field => $rules) {
            $copy = self::COPY[$this->copyKey($field, $rules)] ?? null;

            if ($copy === null) {
                // A rule without a bilingual copy still has to be reported.
                $this->line("{$field}: ".implode(' ', $validator->errors()->get($field)));

                continue;
            }

            $this->line("{$field}: {$copy['id']}");
            $this->line($copy['en']);
        }
    }

    /**
     * The copy key of a failed field.
     *
     * The failed rules are the keys of the field's rule list.
     *
     * @param  array<string, array<int, mixed>>  $rules
     */
    private function copyKey(string $field, array $rules): string
    {
        foreach (array_keys($rules) as $rule) {
            // The `Password` rule object reports itself under its class name.
            $key = $rule === Password::class
                ? $field.'.min'
                : $field.'.'.Str::kebab($rule);

            if (isset(self::COPY[$key])) {
                return $key;
            }
        }

        return $field.'.'.Str::kebab((string) (array_key_first($rules) ?? 'required'));
    }
}
