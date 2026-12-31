php  := env_var_or_default("PHP", "php")
port := env_var_or_default("PORT", "8000")

mongo_uri := env_var_or_default("MONGO_URI", "mongodb://127.0.0.1:27017")
mongo_db  := env_var_or_default("MONGO_DB", "sikandang")

default:
    @just --list

db-setup:
    cd backend && composer install && php db/mongodb/setup.php

db-test-users:
    cd backend && php db/mongodb/test-users.php

db-verify:
    mongo-go "{{mongo_uri}}/{{mongo_db}}" --quiet -f backend/db/mongodb/verify.js

serve:
    {{php}} -S 127.0.0.1:{{port}} -t backend/public backend/public/router.php

serve-web:
    {{php}} -S 127.0.0.1:8080 -t frontend deploy/router.php

api-test:
    curl -i http://localhost:{{port}}/sikandang/api/health
