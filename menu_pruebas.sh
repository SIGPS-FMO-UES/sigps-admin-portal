#!/bin/bash
# ==============================================================================
# Menú interactivo de ejecución de pruebas QA - SIGPS Admin Portal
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

# Función para verificar el contenedor Docker
verificar_docker() {
    if ! docker ps --format '{{.Names}}' | grep -q "^${CONTAINER}$"; then
        echo -e "${C_RED}${C_BOLD}[!] Error:${C_RESET} El contenedor Docker '${CONTAINER}' no está corriendo."
        echo -e "Por favor, inicia los contenedores con: ${C_YELLOW}docker compose up -d${C_RESET}"
        exit 1
    fi
}

# Función para ejecutar una prueba
ejecutar_prueba() {
    local test_file="$1"
    local titulo="$2"

    echo ""
    echo -e "${C_CYAN}${C_BOLD}======================================================================${C_RESET}"
    echo -e "${C_GREEN}${C_BOLD} Ejecutando:${C_RESET} ${titulo}"
    echo -e "${C_CYAN}${C_BOLD} Archivo:${C_RESET} tests/Feature/${test_file}"
    echo -e "${C_CYAN}${C_BOLD}======================================================================${C_RESET}"
    echo ""

    if [ -t 0 ] && [ -t 1 ]; then
        docker exec -it "$CONTAINER" php artisan test --testdox "tests/Feature/${test_file}"
    else
        docker exec "$CONTAINER" php artisan test --testdox "tests/Feature/${test_file}"
    fi

    echo ""
    echo -e "${C_CYAN}----------------------------------------------------------------------${C_RESET}"
    read -p "Presione [Enter] para volver al menú..."
}

# Función para ejecutar todas las pruebas
ejecutar_todas() {
    echo ""
    echo -e "${C_MAGENTA}${C_BOLD}======================================================================${C_RESET}"
    echo -e "${C_GREEN}${C_BOLD} Ejecutando TODAS las pruebas del portal administrativo...${C_RESET}"
    echo -e "${C_MAGENTA}${C_BOLD}======================================================================${C_RESET}"
    echo ""

    if [ -t 0 ] && [ -t 1 ]; then
        docker exec -it "$CONTAINER" php artisan test tests/Feature/
    else
        docker exec "$CONTAINER" php artisan test tests/Feature/
    fi

    echo ""
    echo -e "${C_MAGENTA}----------------------------------------------------------------------${C_RESET}"
    read -p "Presione [Enter] para volver al menú..."
}

# Bucle principal del menú
verificar_docker

while true; do
    clear
    echo -e "${C_BLUE}${C_BOLD}╔══════════════════════════════════════════════════════════════════════╗${C_RESET}"
    echo -e "${C_BLUE}${C_BOLD}║           SISTEMA DE GESTIÓN Y EVALUACIÓN DE PRUEBAS QA             ║${C_RESET}"
    echo -e "${C_BLUE}${C_BOLD}║                     sigps-admin-portal                               ║${C_RESET}"
    echo -e "${C_BLUE}${C_BOLD}╚══════════════════════════════════════════════════════════════════════╝${C_RESET}"
    echo -e "${C_YELLOW}Contenedor activo:${C_RESET} ${CONTAINER}  |  ${C_YELLOW}Entorno:${C_RESET} Docker / PHP 8.4 / PHPUnit"
    echo ""
    echo -e "${C_BOLD}--- Pruebas de Coordinación y Tutoría (Juan Sandoval) ---${C_RESET}"
    echo -e " ${C_CYAN}1)${C_RESET} QA-36: Login y sesión expirada (AuthTest)"
    echo -e " ${C_CYAN}2)${C_RESET} QA-37: Menús y rutas protegidas por rol (RolMenuYRutasProtegidasTest)"
    echo -e " ${C_CYAN}3)${C_RESET} QA-38: Asignación de tutor (AsignacionTutorTest)"
    echo -e " ${C_CYAN}4)${C_RESET} QA-39: Reasignación de tutor e historial (ReasignacionTutorTest)"
    echo -e " ${C_CYAN}5)${C_RESET} QA-40: Consulta de proyectos asignados (ConsultaAsignadosTutorTest)"
    echo -e " ${C_CYAN}6)${C_RESET} QA-41: Bandeja documental del tutor (BandejaDocumentalTutorTest)"
    echo -e " ${C_CYAN}7)${C_RESET} QA-42: Dictamen técnico tutor aprobar/rechazar (DictamenTutorTest)"
    echo -e " ${C_CYAN}8)${C_RESET} QA-43: Revisión posterior del coordinador (RevisionPosteriorCoordinadorTest)"
    echo -e " ${C_CYAN}9)${C_RESET} QA-44: Dictamen coordinador y regla anti-bypass (DictamenCoordinadorAntiBypassTest)"
    echo -e "${C_CYAN}10)${C_RESET} QA-45: Envío a Proyección Social (EnvioProyeccionSocialTest)"
    echo -e "${C_CYAN}11)${C_RESET} QA-46: Historial documental y auditoría (HistorialDocumentalTest)"
    echo -e "${C_CYAN}12)${C_RESET} QA-47: Flujo multinivel Tutor -> Coord -> UPS (FlujoAprobacionMultinivelTest)"
    echo ""
    echo -e "${C_BOLD}--- Pruebas de Robustez y Seguridad (Gerson Alegría) ---${C_RESET}"
    echo -e "${C_CYAN}13)${C_RESET} QA-48: Rechazos y observaciones obligatorias (RechazosYObservacionesTest)"
    echo -e "${C_CYAN}14)${C_RESET} QA-49: Reasignación durante revisión activa (ReasignacionEnRevisionTest)"
    echo -e "${C_CYAN}15)${C_RESET} QA-50: Seguridad por URL directa no autorizada (SeguridadUrlDirectaDocumentoTest)"
    echo -e "${C_CYAN}16)${C_RESET} QA-51: Revisión grupal y demo de interfaces (RevisionGrupalYDocumentacionTest)"
    echo ""
    echo -e "${C_BOLD}--- Integración y Aceptación Final (Pedro) ---${C_RESET}"
    echo -e "${C_CYAN}17)${C_RESET} QA-83: Flujo integrado completo Tutor -> Coord -> UPS (FlujoIntegradoTutorCoordinadorUpsTest)"
    echo -e "${C_CYAN}18)${C_RESET} QA-84: Aceptación de asignación y aprobación (AceptacionFlujoAsignacionYAprobacionTest)"
    echo ""
    echo -e "${C_BOLD}--- Acciones Globales ---${C_RESET}"
    echo -e " ${C_GREEN}T)${C_RESET} Ejecutar ${C_GREEN}${C_BOLD}TODAS${C_RESET} las pruebas del portal juntas"
    echo -e " ${C_RED}0)${C_RESET} Salir"
    echo ""
    read -p " Ingrese el número o letra de la prueba que desea ejecutar: " opcion

    case "$opcion" in
        1)  ejecutar_prueba "AuthTest.php" "QA-36: Login y sesión expirada" ;;
        2)  ejecutar_prueba "RolMenuYRutasProtegidasTest.php" "QA-37: Menús y rutas protegidas por rol" ;;
        3)  ejecutar_prueba "AsignacionTutorTest.php" "QA-38: Asignación de tutor" ;;
        4)  ejecutar_prueba "ReasignacionTutorTest.php" "QA-39: Reasignación de tutor e historial" ;;
        5)  ejecutar_prueba "ConsultaAsignadosTutorTest.php" "QA-40: Consulta de asignados por tutor" ;;
        6)  ejecutar_prueba "BandejaDocumentalTutorTest.php" "QA-41: Bandeja documental del tutor" ;;
        7)  ejecutar_prueba "DictamenTutorTest.php" "QA-42: Dictamen técnico de tutor" ;;
        8)  ejecutar_prueba "RevisionPosteriorCoordinadorTest.php" "QA-43: Revisión posterior de coordinador" ;;
        9)  ejecutar_prueba "DictamenCoordinadorAntiBypassTest.php" "QA-44: Dictamen coordinador y anti-bypass" ;;
        10) ejecutar_prueba "EnvioProyeccionSocialTest.php" "QA-45: Envío a Proyección Social" ;;
        11) ejecutar_prueba "HistorialDocumentalTest.php" "QA-46: Historial documental y auditoría" ;;
        12) ejecutar_prueba "FlujoAprobacionMultinivelTest.php" "QA-47: Flujo multinivel Tutor -> Coord -> UPS" ;;
        13) ejecutar_prueba "RechazosYObservacionesTest.php" "QA-48: Rechazos y observaciones obligatorias" ;;
        14) ejecutar_prueba "ReasignacionEnRevisionTest.php" "QA-49: Reasignación durante revisión activa" ;;
        15) ejecutar_prueba "SeguridadUrlDirectaDocumentoTest.php" "QA-50: Seguridad por URL directa" ;;
        16) ejecutar_prueba "RevisionGrupalYDocumentacionTest.php" "QA-51: Revisión grupal y demo" ;;
        17) ejecutar_prueba "FlujoIntegradoTutorCoordinadorUpsTest.php" "QA-83: Flujo integrado completo" ;;
        18) ejecutar_prueba "AceptacionFlujoAsignacionYAprobacionTest.php" "QA-84: Aceptación tutor y coordinador" ;;
        t|T) ejecutar_todas ;;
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
