<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// CRIAR NOVA EQUIPE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $dados = json_decode(file_get_contents('php://input'), true);
    
    $nome = $dados['nome'] ?? '';
    $senha = $dados['senha'] ?? '';
    $cor = $dados['cor'] ?? '#333333';
    $logo_url = $dados['logo_url'] ?? null;
    $lider = $dados['lider'] ?? '';
    $vice = $dados['vice'] ?? '';
    $membros = $dados['membros'] ?? [];
    
    // Validações
    if (empty($nome) || empty($senha)) {
        echo json_encode(['erro' => true, 'mensagem' => 'Nome e senha são obrigatórios']);
        exit;
    }
    
    if (empty($lider)) {
        echo json_encode(['erro' => true, 'mensagem' => 'É necessário ter um líder']);
        exit;
    }
    
    // Inserir equipe
    $sql = "INSERT INTO equipes (nome, senha, cor, logo_url) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $nome, $senha, $cor, $logo_url);
    
    if ($stmt->execute()) {
        $id_equipe = $conn->insert_id;
        
        // Inserir líder
        $sql_membro = "INSERT INTO membros_equipe (id_equipe, nome, cargo) VALUES (?, ?, ?)";
        $stmt_membro = $conn->prepare($sql_membro);
        
        $cargo = 'lider';
        $stmt_membro->bind_param("iss", $id_equipe, $lider, $cargo);
        $stmt_membro->execute();
        
        // Inserir vice-líder se fornecido
        if (!empty($vice)) {
            $cargo = 'vice';
            $stmt_membro->bind_param("iss", $id_equipe, $vice, $cargo);
            $stmt_membro->execute();
        }
        
        // Inserir membros
        $cargo = 'membro';
        foreach ($membros as $membro_nome) {
            if (!empty($membro_nome)) {
                $stmt_membro->bind_param("iss", $id_equipe, $membro_nome, $cargo);
                $stmt_membro->execute();
            }
        }
        
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Equipe criada com sucesso!',
            'id_equipe' => $id_equipe
        ]);
    } else {
        echo json_encode(['erro' => true, 'mensagem' => 'Erro ao criar equipe']);
    }
}

// LISTAR EQUIPES COM MEMBROS
elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    $sql = "SELECT * FROM equipes ORDER BY nome";
    $result = $conn->query($sql);
    
    $equipes = [];
    
    while ($equipe = $result->fetch_assoc()) {
        $id_equipe = $equipe['id_equipe'];
        
        // Buscar membros da equipe
        $sql_membros = "SELECT nome, cargo FROM membros_equipe WHERE id_equipe = ? ORDER BY 
                        FIELD(cargo, 'lider', 'vice', 'membro')";
        $stmt = $conn->prepare($sql_membros);
        $stmt->bind_param("i", $id_equipe);
        $stmt->execute();
        $result_membros = $stmt->get_result();
        
        $membros = [];
        while ($membro = $result_membros->fetch_assoc()) {
            $membros[] = $membro;
        }
        
        $equipe['membros'] = $membros;
        $equipes[] = $equipe;
    }
    
    echo json_encode([
        'sucesso' => true,
        'equipes' => $equipes
    ]);
}
?>
