<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

$id_equipe = $_GET['id_equipe'] ?? null;

if (!$id_equipe) {
    echo json_encode(['erro' => true, 'mensagem' => 'ID da equipe não fornecido']);
    exit;
}

try {
    // Buscar dados da equipe
    $sql = "SELECT 
                e.*,
                COUNT(DISTINCT pe.id_prova) as provas_concluidas,
                COUNT(DISTINCT fv.id_foto) as fotos_enviadas,
                COUNT(DISTINCT CASE WHEN fv.status = 'aprovada' THEN fv.id_foto END) as fotos_aprovadas,
                COUNT(DISTINCT CASE WHEN fv.status = 'rejeitada' THEN fv.id_foto END) as fotos_rejeitadas,
                COUNT(DISTINCT CASE WHEN fv.status = 'pendente' THEN fv.id_foto END) as fotos_pendentes
            FROM equipes e
            LEFT JOIN progresso_equipes pe ON e.id_equipe = pe.id_equipe AND pe.concluida = TRUE
            LEFT JOIN fotos_validacao fv ON e.id_equipe = fv.id_equipe
            WHERE e.id_equipe = ?
            GROUP BY e.id_equipe";

    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        throw new Exception("Erro ao preparar query: " . $conn->error);
    }
    
    $stmt->bind_param("i", $id_equipe);
    $stmt->execute();
    $equipe = $stmt->get_result()->fetch_assoc();

    if (!$equipe) {
        echo json_encode(['erro' => true, 'mensagem' => 'Equipe não encontrada']);
        exit;
    }

    // Buscar membros da equipe
    $sql_membros = "SELECT * FROM membros_equipe WHERE id_equipe = ? ORDER BY 
                    CASE cargo 
                        WHEN 'lider' THEN 1 
                        WHEN 'vice' THEN 2 
                        ELSE 3 
                    END, nome ASC";

    $stmt_membros = $conn->prepare($sql_membros);

    if (!$stmt_membros) {
        throw new Exception("Erro ao preparar query membros: " . $conn->error);
    }

    $stmt_membros->bind_param("i", $id_equipe);
    $stmt_membros->execute();
    $result_membros = $stmt_membros->get_result();

    $membros = [];
    while ($row = $result_membros->fetch_assoc()) {
        // Renomear cargo para hierarquia para compatibilidade com o frontend
        $row['hierarquia'] = $row['cargo'];
        $membros[] = $row;
    }

    // Calcular posição no ranking
    $sql_posicao = "SELECT COUNT(*) + 1 as posicao 
                    FROM equipes 
                    WHERE pontuacao_total > ? OR (pontuacao_total = ? AND id_equipe < ?)";
    
    $stmt_pos = $conn->prepare($sql_posicao);
    
    if (!$stmt_pos) {
        throw new Exception("Erro ao preparar query posição: " . $conn->error);
    }
    
    $stmt_pos->bind_param("iii", $equipe['pontuacao_total'], $equipe['pontuacao_total'], $id_equipe);
    $stmt_pos->execute();
    $posicao_result = $stmt_pos->get_result()->fetch_assoc();
    $posicao = $posicao_result['posicao'] ?? 1;

    echo json_encode([
        'sucesso' => true,
        'equipe' => $equipe,
        'membros' => $membros,
        'posicao_ranking' => $posicao
    ]);

} catch (Exception $e) {
    echo json_encode([
        'erro' => true, 
        'mensagem' => 'Erro no servidor: ' . $e->getMessage()
    ]);
}
?>
