#!/bin/bash

# 🚀 Script de Sincronización GitHub ↔ Hostinger VPS
# Autor: PANAS Ecosystem
# Descripción: Sincroniza automáticamente el repositorio con Hostinger VPS

set -e

# Colores para output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuración (usar variables de entorno, con defaults seguros)
VPS_HOST="${VPS_HOST:?VPS_HOST no definido}"
VPS_USER="${VPS_USER:?VPS_USER no definido}"
VPS_PORT="${VPS_PORT:-22}"
VPS_PATH="${VPS_PATH:?VPS_PATH no definido}"
VPS_SSH_KEY_PATH="${VPS_SSH_KEY_PATH:-}"
HOSTINGER_API_KEY="${HOSTINGER_API_KEY:-}"
GITHUB_REPO="${GITHUB_REPO:-https://github.com/panacea-icono/panas-landing.git}"
WP_ONLY="${WP_ONLY:-false}"

echo -e "${BLUE}🚀 Iniciando sincronización GitHub ↔ Hostinger VPS${NC}"
echo "=================================================="

# Función para verificar conectividad
check_connectivity() {
    echo -e "${YELLOW}🔍 Verificando conectividad...${NC}"
    
    # Verificar GitHub
    if git ls-remote $GITHUB_REPO > /dev/null 2>&1; then
        echo -e "${GREEN}✅ GitHub: Conectado${NC}"
    else
        echo -e "${RED}❌ GitHub: Error de conexión${NC}"
        exit 1
    fi
    
    # Verificar VPS
    if ssh -o ConnectTimeout=10 -p $VPS_PORT $VPS_USER@$VPS_HOST "echo 'VPS conectado'" > /dev/null 2>&1; then
        echo -e "${GREEN}✅ VPS Hostinger: Conectado${NC}"
    else
        echo -e "${RED}❌ VPS Hostinger: Error de conexión${NC}"
        exit 1
    fi
    
    # Verificar API Hostinger (opcional si se configuró la clave)
    if [ -n "$HOSTINGER_API_KEY" ]; then
        API_RESPONSE=$(curl -s -w "%{http_code}" -o /dev/null \
            -H "Authorization: Bearer $HOSTINGER_API_KEY" \
            -H "Content-Type: application/json" \
            "https://developers.hostinger.com/api/vps/v1/virtual-machines")
        if [ "$API_RESPONSE" = "200" ]; then
            echo -e "${GREEN}✅ API Hostinger: Conectada${NC}"
        else
            echo -e "${YELLOW}⚠️  API Hostinger: Respuesta $API_RESPONSE${NC}"
        fi
    fi
}

# Función para sincronizar desde GitHub
sync_from_github() {
    echo -e "${YELLOW}📥 Sincronizando desde GitHub...${NC}"
    
    # Pull latest changes
    git pull origin main
    
    # Build project
    echo -e "${YELLOW}🔨 Construyendo proyecto...${NC}"
    npm ci
    npm run build
    
    echo -e "${GREEN}✅ Sincronización desde GitHub completada${NC}"
}

# Función para desplegar a VPS
deploy_to_vps() {
    echo -e "${YELLOW}🚀 Desplegando a VPS Hostinger...${NC}"
    
    # Crear directorio si no existe
    ssh -p $VPS_PORT $VPS_USER@$VPS_HOST "mkdir -p $VPS_PATH"
    
    # Sincronizar archivos (modo WordPress opcional)
    if [ "$WP_ONLY" = "true" ]; then
        SRC_DIR="wp-content/"
        DEST_DIR="$VPS_PATH/wp-content/"
    else
        SRC_DIR="./"
        DEST_DIR="$VPS_PATH/"
    fi

    RSYNC_SSH="ssh -p $VPS_PORT"
    if [ -n "$VPS_SSH_KEY_PATH" ]; then
        RSYNC_SSH="ssh -p $VPS_PORT -i $VPS_SSH_KEY_PATH"
    fi

    rsync -avz --delete \
        --exclude='.git' \
        --exclude='node_modules' \
        --exclude='.env' \
        --exclude='dist' \
        --exclude='wp-content/cache' \
        --exclude='wp-content/ai1wm-backups' \
        --exclude='wp-content/upgrade' \
        -e "$RSYNC_SSH" \
        "$SRC_DIR" "$VPS_USER@$VPS_HOST:$DEST_DIR"
    
    # Ejecutar comandos en VPS
    ssh -p $VPS_PORT ${VPS_SSH_KEY_PATH:+-i $VPS_SSH_KEY_PATH} $VPS_USER@$VPS_HOST << EOF
        cd $VPS_PATH
        if [ "$WP_ONLY" != "true" ]; then
            echo "📦 Instalando dependencias en VPS..."
            npm ci --production || true
            echo "🔨 Construyendo en VPS..."
            npm run build || true
            echo "🔄 Reiniciando aplicación..."
            pm2 restart panas-landing || pm2 start npm --name "panas-landing" -- run start || true
        fi
        echo "✅ Aplicación desplegada en VPS"
EOF
    
    echo -e "${GREEN}✅ Despliegue a VPS completado${NC}"
}

# Función para sincronizar desde VPS
sync_from_vps() {
    echo -e "${YELLOW}📤 Sincronizando desde VPS...${NC}"
    
    # Pull changes from VPS
    ssh -p $VPS_PORT $VPS_USER@$VPS_HOST << EOF
        cd $VPS_PATH
        git add .
        git commit -m "Sync from VPS - $(date)" || true
        git push origin main
EOF
    
    # Pull to local
    git pull origin main
    
    echo -e "${GREEN}✅ Sincronización desde VPS completada${NC}"
}

# Función para verificar estado
check_status() {
    echo -e "${YELLOW}📊 Verificando estado del sistema...${NC}"
    
    # Estado local
    echo -e "${BLUE}📁 Estado local:${NC}"
    git status --short
    
    # Estado VPS
    echo -e "${BLUE}🖥️  Estado VPS:${NC}"
    ssh -p $VPS_PORT $VPS_USER@$VPS_HOST << EOF
        cd $VPS_PATH
        echo "Git status:"
        git status --short
        echo "PM2 status:"
        pm2 status panas-landing || echo "PM2 no configurado"
EOF
    
    # Estado API Hostinger
    echo -e "${BLUE}🌐 Estado API Hostinger:${NC}"
    curl -s -H "Authorization: Bearer $HOSTINGER_API_KEY" \
         -H "Content-Type: application/json" \
         "https://developers.hostinger.com/api/vps/v1/virtual-machines" | \
         jq '.data[0].status' 2>/dev/null || echo "API no disponible"
}

# Función principal
main() {
    case "${1:-sync}" in
        "check")
            check_connectivity
            check_status
            ;;
        "sync")
            check_connectivity
            sync_from_github
            deploy_to_vps
            check_status
            ;;
        "from-vps")
            check_connectivity
            sync_from_vps
            ;;
        "deploy")
            check_connectivity
            deploy_to_vps
            ;;
        "status")
            check_status
            ;;
        *)
            echo -e "${BLUE}Uso: $0 [comando]${NC}"
            echo ""
            echo "Comandos disponibles:"
            echo "  check     - Verificar conectividad y estado"
            echo "  sync      - Sincronización completa (default)"
            echo "  from-vps  - Sincronizar desde VPS a GitHub"
            echo "  deploy    - Solo desplegar a VPS"
            echo "  status    - Mostrar estado del sistema"
            echo ""
            echo "Ejemplos:"
            echo "  $0 sync      # Sincronización completa"
            echo "  $0 check     # Solo verificar estado"
            echo "  $0 from-vps  # Sincronizar desde VPS"
            ;;
    esac
}

# Ejecutar función principal
main "$@"

echo -e "${GREEN}🎉 Proceso completado${NC}"
