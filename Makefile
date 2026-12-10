up:      ; docker compose up -d --build
down:    ; docker compose down
logs:    ; docker compose logs -f api worker
migrate: ; docker compose exec api php artisan migrate
shell:   ; docker compose exec api sh
ps:      ; docker compose ps
