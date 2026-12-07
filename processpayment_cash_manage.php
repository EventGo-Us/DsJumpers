<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_id'], $_SESSION['nombre_db'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'description' => 'La sesión expiró. Inicia sesión nuevamente.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'description' => 'Método no permitido.']);
    exit;
}

include_once 'config/config.php';
include_once 'config/database.php';

$db = (new Database())->getConnection();

try {
    if (!$db) {
        throw new RuntimeException('No fue posible conectar con la base de datos.');
    }
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $action = $_POST['action'] ?? '';
    $paymentId = filter_var($_POST['payment_id'] ?? null, FILTER_VALIDATE_INT);
    $leadId = filter_var($_POST['lead_id'] ?? null, FILTER_VALIDATE_INT);
    if (!in_array($action, ['edit', 'cancel'], true) || !$paymentId || !$leadId) {
        throw new InvalidArgumentException('La solicitud no es válida.');
    }

    $db->beginTransaction();

    $stmt = $db->prepare('SELECT Id, Total FROM lead WHERE Id = ? FOR UPDATE');
    $stmt->execute([$leadId]);
    $lead = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$lead) {
        throw new RuntimeException('No se encontró el evento.', 404);
    }

    $stmt = $db->prepare('SELECT Id, IdLead, Platform, Amount, TransactionId, Estatus FROM payments WHERE Id = ? AND IdLead = ? FOR UPDATE');
    $stmt->execute([$paymentId, $leadId]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$payment) {
        throw new RuntimeException('No se encontró el pago para este evento.', 404);
    }

    $platform = strtolower(trim((string) $payment['Platform']));
    if (!in_array($platform, ['efectivo', 'transferencia'], true)) {
        throw new RuntimeException('Solo se pueden modificar pagos en efectivo o transferencia.', 403);
    }
    if ($payment['Estatus'] !== 'A') {
        throw new RuntimeException('El pago ya no está activo.', 409);
    }

    if ($action === 'edit') {
        $amountInput = trim((string) ($_POST['amount'] ?? ''));
        if (!preg_match('/^(?:\d+(?:\.\d{1,2})?|\.\d{1,2})$/D', $amountInput)) {
            throw new InvalidArgumentException('Ingresa un monto válido con máximo dos decimales.');
        }
        $amount = round((float) $amountInput, 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('El monto debe ser mayor a cero.');
        }

        $reference = trim((string) ($_POST['reference'] ?? ''));
        if (strlen($reference) > 255) {
            throw new InvalidArgumentException('La referencia no puede exceder 255 caracteres.');
        }

        $stmt = $db->prepare("SELECT COALESCE(SUM(Amount), 0) FROM payments WHERE IdLead = ? AND Estatus = 'A' AND Id <> ?");
        $stmt->execute([$leadId, $paymentId]);
        $paidByOtherPayments = (float) $stmt->fetchColumn();
        $availableBalance = (float) $lead['Total'] - $paidByOtherPayments;
        if ($amount > $availableBalance + 0.00001) {
            throw new InvalidArgumentException('El monto excede el saldo pendiente del evento.');
        }

        $stmt = $db->prepare('UPDATE payments SET Amount = ?, TransactionId = ? WHERE Id = ? AND IdLead = ? AND Estatus = ?');
        $stmt->execute([$amount, $reference !== '' ? $reference : null, $paymentId, $leadId, 'A']);
    } else {
        $stmt = $db->prepare('UPDATE payments SET Estatus = ? WHERE Id = ? AND IdLead = ? AND Estatus = ?');
        $stmt->execute(['C', $paymentId, $leadId, 'A']);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('El pago cambió mientras se procesaba. Actualiza la página e inténtalo de nuevo.', 409);
        }
    }

    $stmt = $db->prepare("SELECT COALESCE(SUM(Amount), 0) FROM payments WHERE IdLead = ? AND Estatus = 'A'");
    $stmt->execute([$leadId]);
    $activePayments = (float) $stmt->fetchColumn();
    $stmt = $db->prepare('UPDATE lead SET Balance = ? WHERE Id = ?');
    $stmt->execute([(float) $lead['Total'] - $activePayments, $leadId]);

    $stmt = $db->prepare('SELECT * FROM payments WHERE IdLead = ? ORDER BY Id');
    $stmt->execute([$leadId]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $db->commit();

    echo json_encode([
        'status' => 'success',
        'pagos' => $payments
    ]);
} catch (InvalidArgumentException $exception) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(400);
    echo json_encode(['status' => 'error', 'description' => $exception->getMessage()]);
} catch (RuntimeException $exception) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    $status = in_array($exception->getCode(), [403, 404, 409], true) ? $exception->getCode() : 500;
    if ($status === 500) {
        error_log($exception->getMessage());
    }
    http_response_code($status);
    echo json_encode(['status' => 'error', 'description' => $status === 500 ? 'No se pudo procesar el pago.' : $exception->getMessage()]);
} catch (Throwable $exception) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log($exception->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'description' => 'No se pudo procesar el pago.']);
}
