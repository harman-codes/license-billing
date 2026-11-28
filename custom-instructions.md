# Follow these instructions in every session.
- Do not use $fillable in any Model as Model::unguard() is already declared in AppServiceProvider.
- Do not create extra migration to add any extra column in the existing migration. Modify the existing migration itself. I'll manually drop all the existing tables from database and rerun the fresh migration.
- Livewire v4 and Filamentphp v5 is installed in the project.
- Detailed filamentphp v5 documentation is available at https://github.com/filamentphp/filament/tree/5.x/docs
- Always use commands to create filament resource or filament page.
- Always use commands to create Livewire component.
- Do not automatically git commit or push.
