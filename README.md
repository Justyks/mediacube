## Подготовка окружения

   ```bash
   cp .env.example .env
   ```

   ```bash
   docker compose up -d --build
   ```

   ```bash
   docker compose exec php bash
   ```

   ```bash
   composer install
   ```

   ```bash
   php artisan migrate:fresh --seed
   ```

   ```bash
   php artisan key:generate
   ```

   ```bash
   php artisan jwt:secret
   ```

## API документация

Актуальная документация по API расположена в каталоге `docs`. 
