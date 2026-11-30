#!/bin/bash
# ==============================================================================
# Menú de Visualización Interactiva Paso a Paso - QA SIGPS
# ==============================================================================

CONTAINER="sigps-admin-app-dev"

# Colores ANSI
C_RESET="\033[0m"
C_BOLD="\033[1m"
C_BLUE="\033[34m"
C_CYAN="\033[36m"
C_GREEN="\033[32m"
C_YELLOW="\033[33m"
C_RED="\033[31m"
C_MAGENTA="\033[35m"

# Verificar que el contenedor esté corriendo
verificar_docker() {
    if ! docker ps --format '{{.Names}}' | grep -q "^${CONTAINER}$"; then
        echo -e "${C_RED}${C_BOLD}[!] Error:${C_RESET} El contenedor Docker '${CONTAINER}' no está corriendo."
        echo -e "Por favor, inicia los contenedores con: ${C_YELLOW}docker compose up -d${C_RESET}"
        exit 1
    fi
}

ejecutar_flujo() {
    local num_flujo="$1"
    local modo_auto="$2"
    local args="$num_flujo"

    if [ "$modo_auto" == "auto" ]; then
        args="$num_flujo --auto"
    fi

    clear
    echo -e "${C_CYAN}${C_BOLD}Iniciando demostración interactiva...${C_RESET}"
    echo ""

    if [ -t 0 ] && [ -t 1 ]; then
        docker exec -it "$CONTAINER" php artisan qa:paso-a-paso $args
    else
        docker exec -i "$CONTAINER" php artisan qa:paso-a-paso $args
    fi

    echo ""
    echo -e "${C_CYAN}----------------------------------------------------------------------${C_RESET}"
    read -p "Presione [Enter] para volver al menú de flujos paso a paso..."
}

verificar_docker

while true; do
    clear
    echo -e "${C_BLUE}${C_BOLD}╔══════════════════════════════════════════════════════════════════════╗${C_RESET}"
    echo -e "${C_BLUE}${C_BOLD}║         VISUALIZADOR INTERACTIVO PASO A PASO DE PRUEBAS QA           ║${C_RESET}"
    echo -e "${C_BLUE}${C_BOLD}║                        sigps-admin-portal                            ║${C_RESET}"
    echo -e "${C_BLUE}${C_BOLD}╚══════════════════════════════════════════════════════════════════════╝${C_RESET}"
    echo -e "${C_YELLOW}Modo interactivo:${C_RESET} Permite ver qué actor, qué acción y qué datos en BD se mueven paso a paso."
    echo ""
    echo -e "${C_BOLD}--- Seleccione el Flujo que desea ver en detalle ---${C_RESET}"
    echo -e " ${C_CYAN}1)${C_RESET} ${C_BOLD}Flujo 1:${C_RESET} Gobernanza Completa (Tutor -> Coord. Carrera -> UPS) [QA-83/84]"
    echo -e "    ${C_GREEN}↳${C_RESET} Ve la asignación, dictamen técnico, aval de carrera y auditoría final."
    echo ""
    echo -e " ${C_CYAN}2)${C_RESET} ${C_BOLD}Flujo 2:${C_RESET} Rechazos y Observaciones Técnicas Obligatorias [QA-48/42]"
    echo -e "    ${C_GREEN}↳${C_RESET} Ve el bloqueo al intentar rechazar en blanco y la devolución justificada."
    echo ""
    echo -e " ${C_CYAN}3)${C_RESET} ${C_BOLD}Flujo 3:${C_RESET} Reglas de Seguridad Anti-Bypass y Control de Roles [QA-44/50]"
    echo -e "    ${C_GREEN}↳${C_RESET} Ve el bloqueo de bypass a coordinadores y el freno 403 a estudiantes."
    echo ""
    echo -e " ${C_CYAN}4)${C_RESET} ${C_BOLD}Flujo 4:${C_RESET} Reasignación de Tutor con Historial de Trazabilidad [QA-39/49]"
    echo -e "    ${C_GREEN}↳${C_RESET} Ve cómo se transfiere la tutela sin borrar la auditoría del tutor previo."
    echo ""
    echo -e "${C_BOLD}--- Modos de Visualización Especiales ---${C_RESET}"
    echo -e " ${C_MAGENTA}A)${C_RESET} Modo Automático (Flujo 1 con pausas automáticas de 2s sin presionar Enter)"
    echo -e " ${C_RED}0)${C_RESET} Salir"
    echo ""
    read -r -p " Ingrese una opción [1-4, A, 0]: " opc
    opc=$(echo "$opc" | tr -d '[:space:]')

    case "$opc" in
        1) ejecutar_flujo "1" "manual" ;;
        2) ejecutar_flujo "2" "manual" ;;
        3) ejecutar_flujo "3" "manual" ;;
        4) ejecutar_flujo "4" "manual" ;;
        a|A) ejecutar_flujo "1" "auto" ;;
        0|q|Q)
            echo ""
            echo -e "${C_GREEN}¡Hasta pronto!${C_RESET}"
            exit 0
            ;;
        *)
            echo ""
            echo -e "${C_RED}Opción inválida. Intente de nuevo.${C_RESET}"
            sleep 1.5
            ;;
    esac
done
