<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// CRIAR NOVA PROVA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $dados = json_decode(file_get_contents('php://input'), true);
    
    $titulo = $dados['titulo'] ?? '';
    $enigma = $dados['enigma'] ?? '';
    $imagem_url = $dados['imagem_url'] ?? null;
    $local_correto = $dados['local_correto'] ?? '';
    $pontuacao = $dados['pontuacao'] ?? 0;
    
    // Validações
    if (empty($titulo) || empty($enigma) || empty($local_correto)) {
        echo json_encode(['erro' => true, 'mensagem' => 'Título, enigma e local são obrigatórios']);
        exit;
    }
    
    // Buscar a próxima ordem
    $sql_ordem = "SELECT COALESCE(MAX(ordem), 0) + 1 as proxima_ordem FROM provas";
    $result_ordem = $conn->query($sql_ordem);
    $proxima_ordem = $result_ordem->fetch_assoc()['proxima_ordem'];
    
    // Inserir prova
    $sql = "INSERT INTO provas (titulo, enigma, imagem_url, local_correto, pontuacao, ordem) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssii", $titulo, $enigma, $imagem_url, $local_correto, $pontuacao, $proxima_ordem);
    
    if ($stmt->execute()) {
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Prova criada com sucesso!',
            'id_prova' => $conn->insert_id
        ]);
    } else {
        echo json_encode(['erro' => true, 'mensagem' => 'Erro ao criar prova']);
    }
}

// LISTAR PROVAS
elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    $id_prova = $_GET['id'] ?? null;
    
    // Buscar uma prova específica
    if ($id_prova) {
        $sql = "SELECT * FROM provas WHERE id_prova = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_prova);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $prova = $result->fetch_assoc();
            
            // Buscar dicas da prova
            $sql_dicas = "SELECT * FROM dicas WHERE id_prova = ? ORDER BY ordem";
            $stmt_dicas = $conn->prepare($sql_dicas);
            $stmt_dicas->bind_param("i", $id_prova);
            $stmt_dicas->execute();
            $result_dicas = $stmt_dicas->get_result();
            
            $dicas = [];
            while ($dica = $result_dicas->fetch_assoc()) {
                $dicas[] = $dica;
            }
            
            $prova['dicas'] = $dicas;
            
            echo json_encode([
                'sucesso' => true,
                'prova' => $prova
            ]);
        } else {
            echo json_encode(['erro' => true, 'mensagem' => 'Prova não encontrada']);
        }
    }
    // Listar todas as provas
    else {
        $sql = "SELECT 
                    p.*,
                    COUNT(DISTINCT pe.id_equipe) as equipes_concluiram
                FROM provas p
                LEFT JOIN progresso_equipes pe ON p.id_prova = pe.id_prova AND pe.concluida = TRUE
                GROUP BY p.id_prova
                ORDER BY p.ordem";
        
        $result = $conn->query($sql);
        
        $provas = [];
        while ($row = $result->fetch_assoc()) {
            $provas[] = $row;
        }
        
        echo json_encode([
            'sucesso' => true,
            'provas' => $provas
        ]);
    }
}

// DELETAR PROVA
elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    
    parse_str(file_get_contents("php://input"), $dados);
    $id_prova = $dados['id'] ?? null;
    
    if (!$id_prova) {
        echo json_encode(['erro' => true, 'mensagem' => 'ID da prova não fornecido']);
        exit;
    }
    
    $sql = "DELETE FROM provas WHERE id_prova = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_prova);
    
    if ($stmt->execute()) {
        echo json_encode(['sucesso' => true, 'mensagem' => 'Prova deletada']);
    } else {
        echo json_encode(['erro' => true, 'mensagem' => 'Erro ao deletar prova']);
    }
}
?>
