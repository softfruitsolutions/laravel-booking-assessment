    # playspots-coding-assessment
    
    1. Install Dependencies
        Clone the repository and install the Composer dependencies:
        composer install
        
    2. Configure Environment
        Copy the example environment file:
          Windows
            copy .env.example .env
          Linux / macOS
            cp .env.example .env
    
       Generate the Laravel application key:
          php artisan key:generate
       
    4. Configure MongoDB
        Configure the MongoDB connection in .env.
        Example:
          MONGO_HOST=127.0.0.1
          MONGO_PORT=27017
          MONGO_DATABASE=loyalty_task
          MONGO_USERNAME=
          MONGO_PASSWORD=
    
    5. Run Migrations and Seeders
        php artisan migrate --seed
    
    6. Start the Application
        php artisan serve
