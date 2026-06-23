<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: dashboard-tech.php');
    exit();
}

$tickets_id = $_POST['tickets_id'] ?? null;
$status_id = $_POST['status_id'] ?? null;
$description = trim($_POST['description'] ?? '');

$tech_id = $_SESSION['id'] ?? null;

if (!$tickets_id || !$status_id || !$tech_id) {
    die('Dados obrigatórios não informados.');
}

$date_now = date('Y-m-d H:i:s');

try {

    $pdo->beginTransaction();

    /*
     * Salva histórico do atendimento
     */
    $sqlHistorico = "
        INSERT INTO feedback_histories
        (
            tickets_id,
            status_id,
            description,
            tech_support_id,
            Date
        )
        VALUES
        (
            :tickets_id,
            :status_id,
            :description,
            :tech_id,
            :data_envio
        )
    ";

    $stmt = $pdo->prepare($sqlHistorico);

    $stmt->execute([
        ':tickets_id' => $tickets_id,
        ':status_id' => $status_id,
        ':description' => $description,
        ':tech_id' => $tech_id,
        ':data_envio' => $date_now
    ]);

    /*
     * Atualiza o chamado conforme o status
     */

    if ($status_id == 3) {

        // Chamado concluído

        $sqlTicket = "
            UPDATE tickets
            SET
                status_id = :status_id,
                conclusiondate = NOW()
            WHERE id = :ticket_id
        ";

        $stmtTicket = $pdo->prepare($sqlTicket);

        $stmtTicket->execute([
            ':status_id' => $status_id,
            ':ticket_id' => $tickets_id
        ]);

    } elseif ($status_id == 4) {

        // Aguardando confirmação do usuário

        $sqlTicket = "
            UPDATE tickets
            SET
                status_id = :status_id,
                resolution_notice_date = NOW()
            WHERE id = :ticket_id
        ";

        $stmtTicket = $pdo->prepare($sqlTicket);

        $stmtTicket->execute([
            ':status_id' => $status_id,
            ':ticket_id' => $tickets_id
        ]);

    } else {

        // Qualquer outro status

        $sqlTicket = "
            UPDATE tickets
            SET status_id = :status_id
            WHERE id = :ticket_id
        ";

        $stmtTicket = $pdo->prepare($sqlTicket);

        $stmtTicket->execute([
            ':status_id' => $status_id,
            ':ticket_id' => $tickets_id
        ]);
    }

    $pdo->commit();

    header("Location: detalhes-chamado.php?id=" . $tickets_id . "&sucesso=1");
    exit();

} catch (Exception $e) {

    $pdo->rollBack();

    echo "<h3>Erro ao salvar histórico:</h3>";
    echo "<pre>";
    echo $e->getMessage();
    echo "</pre>";
}
?>