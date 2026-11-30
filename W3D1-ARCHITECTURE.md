# Week 3 – Day 1: EspoCRM Architecture Observations

1. Backend:
EspoCRM uses PHP 8.4+ with the Slim 4 framework for its REST API. PDO and Doctrine DBAL handle database connectivity.

2. Frontend:
The frontend uses Backbone.js, jQuery and Underscore.js. Grunt is used for frontend build tasks. The inspected package.json does not list React as a dependency.

3. Docker and Database:
The local setup uses three separate services: EspoCRM application, MariaDB database and EspoCRM daemon. Separating these services helps isolate application, database and background processing responsibilities. Docker Compose manages the services and their dependencies.

## Local Verification
- URL: http://localhost:8080
- HTTP response: 200 OK
- Application container: Running
- Database container: Healthy
- Daemon container: Running
