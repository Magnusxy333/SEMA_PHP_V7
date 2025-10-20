<?php
session_start();
include 'server.php'; // Caminho ajustado para a raiz

// ... (Restante da verificação de login e coleta de variáveis de formulário) ...

// 2. LÓGICA DE ATUALIZAÇÃO: Verifica se o formulário foi enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Não se limite apenas ao isset($_POST['bt_incluir'])
    
    // Obter o username atual
    $username_atual = $_SESSION['username'];
    
    // -------------------------------------------------------------------
    // ✅ NOVO BLOCO: LÓGICA DE UPLOAD DE FOTO DE PERFIL
    // -------------------------------------------------------------------
    $photo_update_clause = ''; // Variável para adicionar a cláusula de foto na query, se houver upload
    
    if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['foto_perfil']['tmp_name'];
        $file_name = basename($_FILES['foto_perfil']['name']);
        
        // CUIDADO: Crie um nome de arquivo ÚNICO para evitar sobrescrever fotos de outros usuários!
        // Sugestão: Use o ID ou Username do usuário + um timestamp
        $ext = pathinfo($file_name, PATHINFO_EXTENSION);
        $new_file_name = $username_atual . '_' . time() . '.' . $ext;
        
        // Pasta de destino (A pasta 'uploads' deve estar na raiz do projeto, no mesmo nível de 'html')
        $upload_dir = 'uploads/'; 
        $destination = $upload_dir . $new_file_name;
        
        // Tenta mover o arquivo
        if (move_uploaded_file($file_tmp, $destination)) {
            // Sucesso no upload. O caminho salvo no banco deve ser relativo à raiz.
            $photo_path_db = mysql_real_escape_string($destination);
            $photo_update_clause = ", profile_picture_url = '$photo_path_db'";
            
            // Opcional: Deletar a foto antiga do servidor se ela existir, para economizar espaço
            // Lógica omitida para simplificação.
        } else {
            // Se falhar, você pode adicionar uma mensagem de erro ou logar.
            // Por enquanto, apenas ignora a atualização da foto.
        }
    }
    // -------------------------------------------------------------------

    // COLETAR E SANITIZAR OS DADOS DO POST (assumindo que o formulário é o de 'changeInfo.php')
    // Se você usa o mesmo update.php para o formulário do profile.php (apenas foto), você pode omitir as linhas abaixo,
    // mas o seu profile.php só envia a foto, o que requer uma lógica mais específica.
    // Para a LÓGICA DO PROFILE.PHP (APENAS FOTO), vamos focar apenas no $photo_update_clause.
    
    // INÍCIO DA QUERY. Se não houver foto, a query é apenas um UPDATE vazio (que é um erro)
    // Se o profile.php só envia a foto, você precisa de um SELECT ANTES para manter os dados antigos.
    // Para simplificar, vamos assumir que o 'profile.php' *apenas* envia a foto.
    
    if (!empty($photo_update_clause)) {
         // Query de atualização simplificada para APENAS a foto
         $sql_update = "UPDATE tb_register SET profile_picture_url = '$photo_path_db' WHERE username = '$username_atual'";
         
         if (mysql_query($sql_update)) {
            // Redireciona para o perfil com sucesso
            header('Location: html/profile.php?upload=success');
            exit;
         } else {
            echo "Erro ao atualizar a foto: " . mysql_error();
         }
         
    } else {
        // Se a foto não foi enviada/não é válida, redirecione com erro ou para a página
        header('Location: html/profile.php?upload=error');
        exit;
    }
}
?>