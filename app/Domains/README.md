# Domain conventions

Add one namespace per business domain under App\Domains when its first feature is approved. Keep related models and actions together. Use Laravel migrations in database/migrations and the shared MySQL connection.

Use plural snake_case tables and snake_case columns. Use $table->id() for internal unsigned auto-incrementing BIGINT keys and $table->ulid('public_id')->unique() for public identifiers. Keep foreign keys internal. Expose only public IDs in API resources.

Passport routes are disabled until authentication design review. Do not run the skeleton setup scripts for this local environment.
