php  := env_var_or_default("PHP", "php")
port := env_var_or_default("PORT", "8000")

default:
    @just --list

db-setup:
    cd backend && composer install && php db/mongodb/setup.php

db-test-users:
    cd backend && php db/mongodb/test-users.php

serve:
    {{php}} -S 127.0.0.1:{{port}} -t backend/public backend/public/router.php

api-test:
    curl -i http://localhost:{{port}}/sikandang/api/pakan
