#!/usr/bin/env bash
#
# Sincroniza as linhas e paragens da UNIR no Docker local e copia-as para produção.
#
# Porquê: a AMP (paragens.amp.pt) bloqueia o IP do servidor de produção, por isso o
# sync semanal falha lá. A partir de casa funciona. Quando a AMP desbloquear o
# servidor, este script deixa de ser preciso (o scheduler do servidor volta a fazê-lo).
#
# Uso:
#   scripts/sync-unir-to-production.sh            # faz tudo
#   scripts/sync-unir-to-production.sh --dry-run  # sync + verificações, sem tocar em produção
#
# Requisitos: Docker Desktop aberto, containers locais a correr, SSH para o servidor
# sem palavra-passe (chave SSH).

set -euo pipefail

REMOTE="devuser@169.58.213.59"
REMOTE_DIR="/var/www/portugal_bus_backend"
LOG_FILE="$HOME/Library/Logs/portobus-unir-sync.log"
# Proteção: não importar se o local tiver menos de metade das linhas de produção
# (sinal de que a AMP mudou algo e o sync veio incompleto).
MIN_RATIO_PERCENT=50

DRY_RUN=false
[[ "${1:-}" == "--dry-run" ]] && DRY_RUN=true

# O launchd arranca com um PATH mínimo: acrescenta onde o Docker costuma estar.
export PATH="/usr/local/bin:/opt/homebrew/bin:/Applications/Docker.app/Contents/Resources/bin:$PATH"

# Corre a partir da raiz do repositório do backend (onde está o docker-compose.yml).
cd "$(dirname "$0")/.."

mkdir -p "$(dirname "$LOG_FILE")"
log() { echo "$(date '+%Y-%m-%d %H:%M:%S') $*" | tee -a "$LOG_FILE"; }
fail() { log "ERRO: $*"; exit 1; }

# Conta linhas UNIR numa base de dados (local ou remota). MYSQL_PWD evita o aviso
# "password on the command line"; as variáveis MYSQL_* vêm do próprio container.
COUNT_SQL='MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -N -u root "$MYSQL_DATABASE" -e "SELECT COUNT(*) FROM unir_bus_lines"'
count_local()  { docker compose exec -T db sh -c "$COUNT_SQL" | tr -d '[:space:]'; }
count_remote() { ssh -o BatchMode=yes "$REMOTE" "cd $REMOTE_DIR && docker compose exec -T db sh -c '$COUNT_SQL'" | tr -d '[:space:]'; }

log "---- início (dry-run: $DRY_RUN)"

# 1. Pré-requisitos: Docker local e SSH sem palavra-passe.
docker info >/dev/null 2>&1 || fail "Docker não está a correr. Abre o Docker Desktop."
ssh -o BatchMode=yes -o ConnectTimeout=10 "$REMOTE" true \
  || fail "SSH para $REMOTE falhou (sem chave SSH ou servidor inacessível)."

# 2. Sync no Docker local (a AMP aceita o IP de casa). Termina com erro se falhar.
log "A correr o sync local..."
docker compose exec -T app php artisan app:sync-unir-lines >>"$LOG_FILE" 2>&1 \
  || fail "Sync local falhou (ver acima no log). Produção não foi alterada."

# 3. Verificações antes de tocar em produção.
LOCAL_COUNT="$(count_local)"
REMOTE_COUNT="$(count_remote)"
log "Linhas UNIR: local=$LOCAL_COUNT produção=$REMOTE_COUNT"

[[ "$LOCAL_COUNT" =~ ^[0-9]+$ && "$REMOTE_COUNT" =~ ^[0-9]+$ ]] || fail "Contagens inválidas."
(( LOCAL_COUNT > 0 )) || fail "Sync local trouxe 0 linhas. Produção não foi alterada."
if (( REMOTE_COUNT > 0 && LOCAL_COUNT * 100 < REMOTE_COUNT * MIN_RATIO_PERCENT )); then
  fail "Local tem muito menos linhas do que produção ($LOCAL_COUNT vs $REMOTE_COUNT). Produção não foi alterada."
fi

if $DRY_RUN; then
  log "Dry-run: verificações OK, nada foi enviado para produção."
  exit 0
fi

# 4. Exporta só os dados das duas tabelas. --replace: reimportar atualiza em vez de duplicar.
DUMP="$(mktemp -t unir-sync).sql"
trap 'rm -f "$DUMP"' EXIT
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -u root --no-create-info --replace "$MYSQL_DATABASE" unir_bus_lines unir_bus_stops' >"$DUMP" \
  || fail "Exportação falhou."
log "Exportado: $(wc -c <"$DUMP" | tr -d ' ') bytes"

# 5. Envia, importa, limpa a cache da pesquisa de paragens e apaga o ficheiro no servidor.
REMOTE_DUMP="/tmp/unir-sync-$(date +%s).sql"
scp -q -o BatchMode=yes "$DUMP" "$REMOTE:$REMOTE_DUMP" || fail "Cópia para o servidor falhou."
ssh -o BatchMode=yes "$REMOTE" "set -e; cd $REMOTE_DIR; \
  docker compose exec -T db sh -c 'MYSQL_PWD=\"\$MYSQL_ROOT_PASSWORD\" mysql -u root \"\$MYSQL_DATABASE\"' < $REMOTE_DUMP; \
  docker compose exec -T app php artisan cache:clear >/dev/null; \
  rm -f $REMOTE_DUMP" || fail "Importação em produção falhou (ficheiro em $REMOTE:$REMOTE_DUMP)."

log "Importado. Linhas UNIR em produção: $(count_remote)"
log "---- fim OK"
