<?php 
    $isEnglish = strtolower(substr(trim($_SESSION['Idioma'] ?? 'es'), 0, 2)) === 'en';
    $paymentUiText = $isEnglish
        ? [
            'status' => 'Status',
            'actions' => 'Actions',
            'active' => 'Active',
            'cancelled' => 'Cancelled',
            'edit' => 'Edit payment',
            'cancel' => 'Cancel payment',
            'refund' => 'Register refund',
            'editTitle' => 'Edit payment',
            'amount' => 'Amount',
            'reference' => 'Reference',
            'close' => 'Close',
            'save' => 'Save changes',
            'cancelConfirmation' => 'Cancel this payment? The amount will be added back to the outstanding balance.',
            'confirmTitle' => 'Cancel payment?',
            'confirmButton' => 'Yes, cancel',
            'dismissButton' => 'Keep payment',
            'editError' => 'Could not update the payment.',
            'cancelError' => 'Could not cancel the payment.',
            'editRequestError' => 'An error occurred while updating the payment.',
            'cancelRequestError' => 'An error occurred while cancelling the payment.',
            'refundTitle' => 'Register a refund',
            'refundAmount' => 'Amount to refund',
            'refundAvailable' => 'Available to refund',
            'refundMethod' => 'Refund method',
            'refundCash' => 'Cash',
            'refundTransfer' => 'Bank transfer',
            'refundConfirmation' => 'This records a manual refund only; it will not request a refund from the payment provider.',
            'refundConfirmButton' => 'Register refund',
            'refundError' => 'Could not register the refund.',
            'refundRequestError' => 'An error occurred while registering the refund.',
            'refundValidation' => 'Enter an amount greater than zero and no greater than the refundable balance.'
        ]
        : [
            'status' => 'Estado',
            'actions' => 'Acciones',
            'active' => 'Activo',
            'cancelled' => 'Cancelado',
            'edit' => 'Editar pago',
            'cancel' => 'Cancelar pago',
            'refund' => 'Registrar devolución',
            'editTitle' => 'Editar pago',
            'amount' => 'Monto',
            'reference' => 'Referencia',
            'close' => 'Cerrar',
            'save' => 'Guardar cambios',
            'cancelConfirmation' => '¿Cancelar este pago? El monto se sumará nuevamente al saldo pendiente.',
            'confirmTitle' => '¿Cancelar pago?',
            'confirmButton' => 'Sí, cancelar',
            'dismissButton' => 'No, conservar',
            'editError' => 'No se pudo actualizar el pago.',
            'cancelError' => 'No se pudo cancelar el pago.',
            'editRequestError' => 'Ocurrió un error al actualizar el pago.',
            'cancelRequestError' => 'Ocurrió un error al cancelar el pago.',
            'refundTitle' => 'Registrar devolución',
            'refundAmount' => 'Monto a reembolsar',
            'refundAvailable' => 'Disponible para devolución',
            'refundMethod' => 'Método de devolución',
            'refundCash' => 'Efectivo',
            'refundTransfer' => 'Transferencia',
            'refundConfirmation' => 'Esto registra una devolución manual; no solicita un reembolso a la plataforma de pago.',
            'refundConfirmButton' => 'Registrar reembolso',
            'refundError' => 'No se pudo registrar el reembolso.',
            'refundRequestError' => 'Ocurrió un error al registrar el reembolso.',
            'refundValidation' => 'Ingresa un monto mayor a cero y no mayor al saldo reembolsable.'
        ];
    $PayPlatform = $account['Pay_platform'];
    $percentageTable = $PayPlatform === 'OPAY' ? 'opay_account' : 'square_account';
    $stmt = $db->query("SELECT extracharge, percentage FROM {$percentageTable} LIMIT 1");
    $paymentAccount = $stmt->fetch(PDO::FETCH_ASSOC);
    $extra_pctj = (int) ($paymentAccount['extracharge'] ?? 0) === 1
        ? (float) ($paymentAccount['percentage'] ?? 0) / 100
        : 0;
    $paypalExtraPctj = (int) ($paypal_account['extracharge'] ?? 0) === 1
        ? (float) ($paypal_account['percentage'] ?? 0) / 100
        : 0;

    $stmt = $db->prepare('SELECT * FROM payments WHERE IdLead = ? ORDER BY Id');
    $stmt->execute([$IdLead]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $leadRefundableCents = 0;
    foreach ($payments as $payment) {
        if (($payment['Estatus'] ?? '') === 'A' && in_array(($payment['Type'] ?? ''), ['Pay', 'Dev'], true)) {
            $leadRefundableCents += (int) round((float) $payment['Amount'] * 100);
        }
    }
    $leadRefundableCents = max(0, $leadRefundableCents);
    $leadRefundableAmount = $leadRefundableCents / 100;
?>
    <script type="text/javascript" src="https://openpay.s3.amazonaws.com/openpay.v1.min.js"></script>
    <script type='text/javascript' src="https://openpay.s3.amazonaws.com/openpay-data.v1.min.js"></script>
<b> <?= Trd(117) ?> </b>
<button id="btn_toggle_pagos" class="btn btn-link">
    [ <span id="texto_boton"><?= Trd(118) ?></span> ]
</button>    

<!-- Contenedor Principal -->
<div class="container mt-4" id="div_pagos" style="display: none;">
    <div class="row">
        <!-- SECCIÓN 1: Listado de Pagos -->
        <div class="col-12 mb-4">
            <div class="border p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="m-0"><?= Trd(119) ?></h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-success btn-sm" id="btn-toggle-refund" type="button" data-bs-toggle="collapse" data-bs-target="#collapseRefundForm" <?= $leadRefundableCents <= 0 ? 'disabled' : '' ?>>
                            + <?= htmlspecialchars($paymentUiText['refund'], ENT_QUOTES, 'UTF-8') ?>
                        </button>
                        <button class="btn btn-outline-dark btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#collapseForm">
                            + <?= Trd(120) ?>
                        </button>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr>
                                <th><?= Trd(121) ?></th>
                                <th><?= Trd(122) ?></th>
                                <th><?= Trd(123) ?></th>
                                <th><?= Trd(124) ?></th>
                                <th><?= Trd(179) ?></th>
                                <th><?= Trd(125) ?></th>
                                <th><?= Trd(126) ?></th>
                                <th><?= Trd(127) ?></th>
                                <th><?= htmlspecialchars($paymentUiText['status'], ENT_QUOTES, 'UTF-8') ?></th>
                                <th><?= htmlspecialchars($paymentUiText['actions'], ENT_QUOTES, 'UTF-8') ?></th>
                            </tr>
                        </thead>
                        <tbody id="listado_pagos">
                            <?php
                                if ($payments) {
                                    foreach ($payments as $pay) {
                                    $isOriginalPayment = ($pay['Type'] ?? '') === 'Pay';
                                    $canManagePayment = $isOriginalPayment
                                        && in_array(strtolower(trim((string) $pay['Platform'])), ['efectivo', 'transferencia'], true)
                                        && ($pay['Estatus'] ?? '') === 'A';
                                    ?>
                                        <tr class="<?= ($pay['Estatus'] ?? '') === 'A' ? '' : 'text-muted' ?>">
                                            <td style="text-align: center;"><?= (int) $pay['Id'] ?></td>
                                            <td style="text-align: center;"><?= htmlspecialchars((string) $pay['DateTime'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td style="text-align: center;"><?= htmlspecialchars((string) $pay['Platform'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td style="text-align: right;">$<?= htmlspecialchars((string) $pay['Amount'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td style="text-align: right;">$<?= htmlspecialchars((string) ($pay['ExtraCharge'] ?? '0.00'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td style="text-align: center;"><?= htmlspecialchars((string) $pay['Currency'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td style="text-align: center;"><?= htmlspecialchars((string) $pay['TransactionId'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td style="text-align: center;"><?= htmlspecialchars((string) $pay['Usuario'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td style="text-align: center;"><?= htmlspecialchars(($pay['Estatus'] ?? '') === 'A' ? $paymentUiText['active'] : $paymentUiText['cancelled'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="text-nowrap" style="text-align: center;">
                                                <?php if ($canManagePayment): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-primary edit-payment"
                                                        data-payment-id="<?= (int) $pay['Id'] ?>"
                                                        data-amount="<?= htmlspecialchars((string) $pay['Amount'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-reference="<?= htmlspecialchars((string) $pay['TransactionId'], ENT_QUOTES, 'UTF-8') ?>"
                                                        title="<?= htmlspecialchars($paymentUiText['edit'], ENT_QUOTES, 'UTF-8') ?>"
                                                        aria-label="<?= htmlspecialchars($paymentUiText['edit'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                                                        <span class="visually-hidden"><?= htmlspecialchars($paymentUiText['edit'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-danger cancel-payment"
                                                        data-payment-id="<?= (int) $pay['Id'] ?>"
                                                        title="<?= htmlspecialchars($paymentUiText['cancel'], ENT_QUOTES, 'UTF-8') ?>"
                                                        aria-label="<?= htmlspecialchars($paymentUiText['cancel'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <i class="fa-solid fa-ban" aria-hidden="true"></i>
                                                        <span class="visually-hidden"><?= htmlspecialchars($paymentUiText['cancel'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (!$canManagePayment): ?>
                                                    <span class="text-muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php
                                    }
                                }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6 mx-auto collapse mt-3" id="collapseRefundForm">
            <div class="border p-4 bg-light">
                <h6 class="mb-2"><?= htmlspecialchars($paymentUiText['refundTitle'], ENT_QUOTES, 'UTF-8') ?></h6>
                <p class="small text-muted"><?= htmlspecialchars($paymentUiText['refundConfirmation'], ENT_QUOTES, 'UTF-8') ?></p>
                <p class="small fw-bold">
                    <?= htmlspecialchars($paymentUiText['refundAvailable'], ENT_QUOTES, 'UTF-8') ?>:
                    $<span id="refund-available-amount"><?= number_format($leadRefundableAmount, 2) ?></span>
                </p>
                <form id="refundPaymentForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold" for="refund_amount"><?= htmlspecialchars($paymentUiText['refundAmount'], ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" class="form-control form-control-sm" id="refund_amount"
                                min="0.01" max="<?= number_format($leadRefundableAmount, 2, '.', '') ?>"
                                step="0.01" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold" for="refund_method"><?= htmlspecialchars($paymentUiText['refundMethod'], ENT_QUOTES, 'UTF-8') ?></label>
                            <select class="form-select form-select-sm" id="refund_method" required>
                                <option value="efectivo"><?= htmlspecialchars($paymentUiText['refundCash'], ENT_QUOTES, 'UTF-8') ?></option>
                                <option value="transferencia"><?= htmlspecialchars($paymentUiText['refundTransfer'], ENT_QUOTES, 'UTF-8') ?></option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success btn-sm" id="submit-refund-button" <?= $leadRefundableCents <= 0 ? 'disabled' : '' ?>>
                        <?= htmlspecialchars($paymentUiText['refundConfirmButton'], ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </form>
            </div>
        </div>

        <!-- SECCIÓN 2: Formulario Oculto (Collapse) -->
        <div class="col-12 col-lg-6 mx-auto collapse mt-3" id="collapseForm">
            <div class="border p-4 bg-light">
                <h6 class="mb-3"><?= Trd(128) ?></h6>
                
                    <div class="row">
                        <!-- Selección de Método -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-bold"><?= Trd(129) ?></label>
                            <select class="form-select form-select-sm" id="tipo_pago" required>
                                <option value=""><?= Trd(130) ?></option>
                                <option value="efectivo"><?= Trd(131) ?></option>
                                <option value="tarjeta"><?= Trd(132) ?></option>
                                <?php 
                                if ($paypal_account['Active'] == 1){
                                    echo '<option value="paypal">PAYPAL</option>';
                                }
                                ?>
                                <option value="transferencia"><?= Trd(133) ?></option>
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label small fw-bold">Monto</label>
                            <input type="text" 
                                style="text-align:right;" 
                                class="form-control form-control-sm" 
                                placeholder="0.00" 
                                id="monto_pago" 
                                required>
                            <!-- Contenedor para mensaje de error -->
                            <div id="monto_error" class="text-danger small d-none"><?= Trd(134) ?></div>
                        </div>
                        <!-- Referencia (Efectivo/Transferencia) -->
                        <div class="col-md-4 mb-3 d-none" id="div_referencia">
                            <label class="form-label small fw-bold"><?= Trd(135) ?></label>
                            <input id="refcia" type="text" class="form-control form-control-sm" placeholder="Número de folio">
                        </div>
                    </div>

                    <!-- Campos de Tarjeta (Fila extra que aparece solo si se elige tarjeta) -->
                    <div class="row d-none" id="div_tarjeta">

                <form id="payment-form" action="#" method="POST">
                    <input type="hidden" name="usuario" id="usuario" value='<?= $_SESSION['user'] ?>'>
                    <input type="hidden" name="token_id" id="token_id">
                    <input type="hidden" name="token" id="token" value="<?php echo $IdLead ?>">
                    <input type="hidden" name="monto" id="monto" value="<?php echo '0.00'?>">
                    <input type="hidden" name="referencia" id="referencia" value="">
                    <input type="hidden" name="tipo-pago" id="tipo-pago" value="">
                    
                        <?php if ($PayPlatform == 'OPAY'){?>
                        <h6 class="fw-bold mb-3"><?= Trd(136) ?></h6>

                        <div class="mb-2">
                            <label class="form-label small fw-bold"><?= Trd(137) ?></label>
                            <input type="text" class="form-control form-control-sm" placeholder="Como aparece en la tarjeta" data-openpay-card="holder_name">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold"><?= Trd(138) ?></label>
                            <input type="text" class="form-control form-control-sm only-numbers" placeholder="0000 0000 0000 0000" data-openpay-card="card_number" maxlength="16">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-4">
                                <label class="form-label small fw-bold"><?= Trd(139) ?></label>
                                <input type="text" class="form-control form-control-sm only-numbers" placeholder="MM" data-openpay-card="expiration_month" maxlength="2">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-bold"><?= Trd(140) ?></label>
                                <input type="text" class="form-control form-control-sm only-numbers" placeholder="AA" data-openpay-card="expiration_year" maxlength="2">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-bold">CVV</label>
                                <input type="text" class="form-control form-control-sm only-numbers" placeholder="CVV" data-openpay-card="cvv2" maxlength="4">
                            </div>
                        </div>
                        <?php }
                        else{
                        ?>
                        <h6 class="fw-bold mb-3"><?= Trd(141) ?></h6>
                            <div id="card-container" class="mb-3"></div>
                        <?php
                        }
                        ?>


                    <div id="payment-status-container" class="mt-3 text-center">

                    </div>

                    

                    <?php if ($PayPlatform == 'OPAY'){
                            //<button class="btn btn-dark" type="button" id="pay-button">Confirmar Pago</button> 
                        }
                        else{
                            //<button id="card-button" type="button" class="btn btn-dark">Confirmar Pago</button>
                        }
                    ?>
                    <div class="text-center mt-3">

                    <?php if ($PayPlatform == 'OPAY'){?>
                    <!--
                          <img src="https://www.openpay.mx/_ipx/_/img/header/openpay-color.svg" alt="Openpay" style="height: 25px; opacity: 0.6;">
                    -->
                    <?php }
                        else{
                    ?>
                    <!--
                          <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/3/3d/Square%2C_Inc._logo.svg/1280px-Square%2C_Inc._logo.svg.png" alt="Square" style="height: 25px; opacity: 0.6;">
                    -->
                    <?php
                    }
                    ?>                    

                      
                    </div>
                </form>                    

            

                    </div>

            <div class="d-flex justify-content-between align-items-center mb-2 opacity-75">
                <span class="text-muted"><?= Trd(142) ?>:</span>
                <span class="fw-bold"  id="display-saldo-hoy" >$0.00</span>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted"><?= Trd(143) ?>:</span>
                <span class="fw-bold"  id="display-saldo-pago">$0.00</span>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2 d-none" id="div-pago-extra">
                <span class="text-muted"><?= Trd(179) ?> (<?= number_format((float)$extra_pctj * 100, 2) ?>%):</span>
                <span class="fw-bold" id="display-pago-extra">$0.00</span>
            </div>

            <hr>

            <div class="p-3 bg-light border rounded">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold d-block text-primary"><?= Trd(144) ?></span>
                    </div>
                    <h2 class="fw-bold mb-0 text-primary" id="display-pago-hoy">$0.00</h2>
                </div>
            </div>                    

            <div class="text-center border-top pt-3 d-none" id="pay-buttons">
                <button type="submit" class="btn btn-dark w-100" id="pay-button"><?= Trd(145) ?></button>
                <button type="button" class="btn btn-link btn-sm text-secondary mt-2" data-bs-toggle="collapse" data-bs-target="#collapseForm"><?= Trd(153) ?></button>
            </div>                        

            <div id="paypal-button-container"  class="d-none" ></div>


            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editPaymentModal" tabindex="-1" aria-labelledby="editPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="editPaymentForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPaymentModalLabel"><?= htmlspecialchars($paymentUiText['editTitle'], ENT_QUOTES, 'UTF-8') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= htmlspecialchars($paymentUiText['close'], ENT_QUOTES, 'UTF-8') ?>"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="payment_id" id="edit_payment_id">
                    <div class="mb-3">
                        <label for="edit_payment_amount" class="form-label"><?= htmlspecialchars($paymentUiText['amount'], ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="number" class="form-control" id="edit_payment_amount" name="amount" min="0.01" step="0.01" required>
                    </div>
                    <div>
                        <label for="edit_payment_reference" class="form-label"><?= htmlspecialchars($paymentUiText['reference'], ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" class="form-control" id="edit_payment_reference" name="reference" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= htmlspecialchars($paymentUiText['close'], ENT_QUOTES, 'UTF-8') ?></button>
                    <button type="submit" class="btn btn-primary" id="save-payment-button"><?= htmlspecialchars($paymentUiText['save'], ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($paypal_account['Active'] ==1):?>
<script src="https://www.paypal.com/sdk/js?client-id=<?= $paypal_account['Id'] ?>&currency=<?= $account['Currency'] ?>&enable-funding=venmo,paylater&buyer-country=<?= $account['Pais'] ?>"></script>

<script>
    paypal.Buttons({
        // Fuerza el flujo de captura inmediata
        commit: true, 

        // Estilo de los botones (opcional, para adaptarlos visualmente)
        style: {
            layout: 'vertical',
            color:  'blue',
            shape:  'rect',
            label:  'paypal'
        },

        createOrder: function(data, actions) {
            const amounts = getPayPalPaymentAmounts();
            const currency = '<?= $account['Currency'] ?>';
            const items = [{
                name: 'Pay Lead <?= $IdLead ?>',
                sku: 'Pay',
                unit_amount: {
                    currency_code: currency,
                    value: amounts.baseAmount
                },
                quantity: '1'
            }];

            if (parseFloat(amounts.extraAmount) > 0) {
                items.push({
                    name: 'Cargo PayPal (' + (paypalExtraPctj * 100).toFixed(2) + '%)',
                    sku: 'PayPalFee',
                    unit_amount: {
                        currency_code: currency,
                        value: amounts.extraAmount
                    },
                    quantity: '1'
                });
            }
            
            return actions.order.create({
                application_context: {
                    shipping_preference: 'NO_SHIPPING' // Sin dirección de envío
                },
                purchase_units: [{
                    amount: {
                        currency_code: currency,
                        value: amounts.totalAmount,
                        breakdown: {
                            item_total: {
                                currency_code: currency,
                                value: amounts.totalAmount
                            }
                        }
                    },
                    items: items
                }]
            });
        },

        onApprove: function(data, actions) {
            return actions.order.capture().then(function(orderData) {
            
                $('#monto').val(getMontoPagoConExtra().toFixed(2))
                $('#tipo-pago').val($('#tipo_pago').val())
                $('#referencia').val($('#refcia').val())            

                var datosFormulario = $('#payment-form').serialize();
                datosFormulario += '&orderID=' + encodeURIComponent(data.orderID);
                $.ajax({
                    url: 'processpayment_paypal.php',
                    method: 'POST',
                    dataType: "json",
                    data: datosFormulario,
                    success: function(respuestaBackend) {
                        if(respuestaBackend.status === 'success') {
                            const divpaypal = document.getElementById('paypal-button-container');
                            divpaypal.classList.add('d-none');                        
                            lanzarMensaje("<?= Trd(148) ?>","exito",5000);
                            render_pagos(respuestaBackend)
                            //$btn.prop("disabled", false).text("Aplicar Pago");
                        }
                    },
                    error: function(err) {
                        var errorMsg = err.responseJSON ? err.responseJSON.description : "Error interno.";
                        lanzarMensaje(`❌ ${errorMsg}`,"error",5000);
                        $btn.prop("disabled", false).text("Aplicar Pago");                        
                    }
                });
            });
        }
    }).render('#paypal-button-container');
</script>
<?php endif;?>

<script>

const extraPctj = <?= json_encode((float)$extra_pctj) ?>;
const paypalExtraPctj = <?= json_encode((float) $paypalExtraPctj) ?>;
const paymentUiText = <?= json_encode($paymentUiText, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function getMontoPagoConExtra() {
    const monto = parseFloat($('#monto_pago').val()) || 0;
    const tipoPago = $('#tipo_pago').val();
    const porcentaje = tipoPago === 'tarjeta'
        ? extraPctj
        : (tipoPago === 'paypal' ? paypalExtraPctj : 0);
    const extra = Math.round((monto * porcentaje + Number.EPSILON) * 100) / 100;

    return monto + extra;
}

function getPayPalPaymentAmounts() {
    const baseAmountCents = Math.round((parseFloat($('#monto_pago').val()) || 0) * 100);
    const extraAmountCents = paypalExtraPctj > 0
        ? Math.round(baseAmountCents * paypalExtraPctj)
        : 0;

    return {
        baseAmount: (baseAmountCents / 100).toFixed(2),
        extraAmount: (extraAmountCents / 100).toFixed(2),
        totalAmount: ((baseAmountCents + extraAmountCents) / 100).toFixed(2)
    };
}

function actualizarResumenPago() {
    const balanceElement = document.getElementById('Balance');
    const balance = parseFloat(balanceElement.value || balanceElement.textContent) || 0;
    const monto = parseFloat($('#monto_pago').val()) || 0;
    const total = getMontoPagoConExtra();
    const extra = total - monto;
    const excedeBalance = monto > balance;

    const tipoPago = $('#tipo_pago').val();
    const porcentaje = tipoPago === 'tarjeta'
        ? extraPctj
        : (tipoPago === 'paypal' ? paypalExtraPctj : 0);
    $('#div-pago-extra').toggleClass('d-none', porcentaje <= 0);
    $('#div-pago-extra .text-muted').text(tipoPago === 'paypal' ? 'Cargo PayPal (' + (porcentaje * 100).toFixed(2) + '%):' : 'Extra tarjeta (' + (porcentaje * 100).toFixed(2) + '%):');
    $('#display-pago-extra').html(formatter.format(extra));
    $('#display-saldo-hoy').html(formatter.format(balance));
    $('#display-saldo-pago').html(formatter.format(balance - monto));
    $('#display-pago-hoy').html(formatter.format(total));

    $('#monto_pago').toggleClass('is-invalid', excedeBalance);
    $('#monto_error').toggleClass('d-none', !excedeBalance);
    $('#pay-button').prop('disabled', excedeBalance);
}

document.addEventListener('DOMContentLoaded', function() {
    const inputMonto = document.getElementById('monto_pago');

    inputMonto.addEventListener('input', function() {
        actualizarResumenPago();
    });
});

document.getElementById('tipo_pago').addEventListener('change', function() {
    const val = this.value;
    const divRef = document.getElementById('div_referencia');
    const divTar = document.getElementById('div_tarjeta');
    const divpaypal = document.getElementById('paypal-button-container');
    const paybuttons = document.getElementById('pay-buttons');
    actualizarResumenPago();

    // Ocultar todo primero
    divRef.classList.add('d-none');
    divTar.classList.add('d-none');
    divpaypal.classList.add('d-none');
    paybuttons.classList.add('d-none');

    

    // Mostrar según selección
    if (val === 'efectivo' || val === 'transferencia') {
        divRef.classList.remove('d-none');
        paybuttons.classList.remove('d-none');
    } else if (val === 'tarjeta') {
        divTar.classList.remove('d-none');
        paybuttons.classList.remove('d-none');
    } else if (val === 'paypal') {
        divpaypal.classList.remove('d-none');
    }
    //paypal-button-container
});

document.querySelectorAll('.only-numbers').forEach(input => {
    input.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
});

document.getElementById('btn_toggle_pagos').addEventListener('click', function(e) {
    e.preventDefault();
    if ($('#token').val() == 0){
        lanzarMensaje('<?= Trd(163) ?>','alerta',4000)
        return;
    }
    const divPagos = document.getElementById('div_pagos');
    const textoBoton = document.getElementById('texto_boton');

    if (divPagos.style.display === 'none') {
        // Mostrar
        divPagos.style.display = 'block';
        textoBoton.textContent = '<?= Trd(99) ?>';
    } else {
        // Ocultar
        divPagos.style.display = 'none';
        textoBoton.textContent = '<?= Trd(118) ?>';
    }
});


$('#monto_pago').on('input', function() {
    this.value = this.value.replace(/[^0-9.]/g, '').replace(/(\..*)\./g, '$1');
});

$('#pay-button').on('click', function(e) {
    e.preventDefault(); // Detenemos el envío automático del formulario
    
    const btn = $(this);
    const tipoPago = $('#tipo_pago').val();
    const monto = parseFloat($('#monto_pago').val()) || 0;
    // 1. Validaciones básicas de negocio
    if (!tipoPago) {
        //alert("Por favor seleccione un método de pago.");
        lanzarMensaje("<?= Trd(146) ?>","alerta",5000);
        return;
    }
    if (monto <= 0 || monto > (parseFloat($('#Balance').val() || $('#Balance').text()) || 0)) {
        //alert("Monto inválido o excede el saldo pendiente.");
        lanzarMensaje("<?= Trd(147) ?>","alerta",5000);
        return;
    }

    // Bloquear botón para evitar múltiples clics
    btn.prop('disabled', true).text('<?= Trd(152) ?>');

    // 2. Lógica según el tipo de pago
    if (tipoPago === 'tarjeta') {
        enviarPagoAlServidor('tarjeta');
    } else {
        enviarPagoAlServidor(null); 
    }
});


function enviarPagoAlServidor(tokenId) {
    $('#monto').val(getMontoPagoConExtra().toFixed(2))
    $('#tipo-pago').val($('#tipo_pago').val())
    $('#referencia').val($('#refcia').val())
    
    if (tokenId == 'tarjeta'){
        pago_t();
    }
    else{
        var $btn = $('#pay-button');

        var datosFormulario = $('#payment-form').serialize();
        $.ajax({
            type: "POST",
            url: "processpayment_cash.php",
            data: datosFormulario,
            dataType: "json",
            success: function(respuestaBackend) {
                if(respuestaBackend.status === 'success') {
                    // Lógica de éxito
                    $('#collapseForm').collapse('hide');
                    //alert("Pago procesado");
                    lanzarMensaje("<?= Trd(148) ?>","exito",5000);
                    render_pagos(respuestaBackend)
                    $btn.prop("disabled", false).text("Aplicar Pago");
                }
            },
            error: function(err) {
                var errorMsg = err.responseJSON ? err.responseJSON.description : "Error interno.";
                lanzarMensaje(`❌ ${errorMsg}`,"error",5000);
                $btn.prop("disabled", false).text("Aplicar Pago");                        
            }
        });    

    }

}

function render_pagos(response){
    const listado = document.getElementById('listado_pagos');
    const pagos = response.pagos;

    listado.innerHTML = '';
    pagos.forEach(pay => {
        const row = document.createElement('tr');
        const values = [
            pay.Id,
            pay.DateTime,
            pay.Platform,
            '$' + pay.Amount,
            '$' + (pay.ExtraCharge || '0.00'),
            pay.Currency,
            pay.TransactionId,
            pay.Usuario,
            pay.Estatus === 'A' ? paymentUiText.active : paymentUiText.cancelled
        ];

        values.forEach((value, index) => {
            const cell = document.createElement('td');
            cell.style.textAlign = index === 3 || index === 4 ? 'right' : 'center';
            cell.textContent = value == null ? '' : value;
            row.appendChild(cell);
        });

        const actions = document.createElement('td');
        actions.className = 'text-nowrap text-center';
        const canManage = pay.Type === 'Pay'
            && pay.Estatus === 'A'
            && ['efectivo', 'transferencia'].includes(String(pay.Platform).toLowerCase());
        if (canManage) {
            const editButton = document.createElement('button');
            editButton.type = 'button';
            editButton.className = 'btn btn-sm btn-outline-primary edit-payment';
            editButton.title = paymentUiText.edit;
            editButton.setAttribute('aria-label', paymentUiText.edit);
            const editIcon = document.createElement('i');
            editIcon.className = 'fa-solid fa-pen-to-square';
            editIcon.setAttribute('aria-hidden', 'true');
            editButton.appendChild(editIcon);
            editButton.dataset.paymentId = pay.Id;
            editButton.dataset.amount = pay.Amount;
            editButton.dataset.reference = pay.TransactionId || '';

            const cancelButton = document.createElement('button');
            cancelButton.type = 'button';
            cancelButton.className = 'btn btn-sm btn-outline-danger cancel-payment ms-1';
            cancelButton.title = paymentUiText.cancel;
            cancelButton.setAttribute('aria-label', paymentUiText.cancel);
            const cancelIcon = document.createElement('i');
            cancelIcon.className = 'fa-solid fa-ban';
            cancelIcon.setAttribute('aria-hidden', 'true');
            cancelButton.appendChild(cancelIcon);
            cancelButton.dataset.paymentId = pay.Id;
            actions.append(editButton, cancelButton);
        } else {
            actions.textContent = '—';
        }
        row.appendChild(actions);
        if (pay.Estatus !== 'A') {
            row.classList.add('text-muted');
        }
        listado.appendChild(row);
    });
    
    const activeAmount = pagos.reduce((total, pay) => total + (pay.Estatus === 'A' ? (parseFloat(pay.Amount) || 0) : 0), 0);
    const refundableCents = pagos.reduce((total, pay) => {
        if (pay.Estatus === 'A' && ['Pay', 'Dev'].includes(pay.Type)) {
            return total + Math.round((parseFloat(pay.Amount) || 0) * 100);
        }
        return total;
    }, 0);
    const refundableAmount = Math.max(0, refundableCents) / 100;
    $('#refund-available-amount').text(refundableAmount.toFixed(2));
    $('#refund_amount').attr('max', refundableAmount.toFixed(2));
    $('#btn-toggle-refund, #submit-refund-button').prop('disabled', refundableAmount <= 0);
    $('#AmountPaid').val(activeAmount.toFixed(2));
    $('#tipo_pago').val('')
    $('#refcia').val('');
    $('#monto_pago').val('0.00');

    recalculate_totals();

    actualizarResumenPago();

}

$('#listado_pagos').on('click', '.edit-payment', function() {
    $('#edit_payment_id').val(this.dataset.paymentId);
    $('#edit_payment_amount').val(this.dataset.amount);
    $('#edit_payment_reference').val(this.dataset.reference);
    $('#editPaymentModal').modal('show');
});

$('#editPaymentForm').on('submit', function(e) {
    e.preventDefault();
    const button = $('#save-payment-button');
    button.prop('disabled', true);
    $.ajax({
        type: 'POST',
        url: 'processpayment_cash_manage.php',
        data: $(this).serialize() + '&action=edit&lead_id=' + encodeURIComponent($('#token').val()),
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                window.location.reload();
                return;
            }
            lanzarMensaje(response.description || paymentUiText.editError, 'error', 5000);
            button.prop('disabled', false);
        },
        error: function(error) {
            const message = error.responseJSON ? error.responseJSON.description : paymentUiText.editRequestError;
            lanzarMensaje(message, 'error', 5000);
            button.prop('disabled', false);
        }
    });
});

$('#listado_pagos').on('click', '.cancel-payment', function() {
    const button = $(this);
    Swal.fire({
        icon: 'warning',
        title: paymentUiText.confirmTitle,
        text: paymentUiText.cancelConfirmation,
        showCancelButton: true,
        confirmButtonText: paymentUiText.confirmButton,
        cancelButtonText: paymentUiText.dismissButton,
        reverseButtons: true
    }).then(function(result) {
        if (!result.isConfirmed) {
            return;
        }

        button.prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: 'processpayment_cash_manage.php',
            data: {
                action: 'cancel',
                payment_id: button.data('paymentId'),
                lead_id: $('#token').val()
            },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    window.location.reload();
                    return;
                }
                lanzarMensaje(response.description || paymentUiText.cancelError, 'error', 5000);
                button.prop('disabled', false);
            },
            error: function(error) {
                const message = error.responseJSON ? error.responseJSON.description : paymentUiText.cancelRequestError;
                lanzarMensaje(message, 'error', 5000);
                button.prop('disabled', false);
            }
        });
    });
});

$('#refundPaymentForm').on('submit', function(e) {
    e.preventDefault();

    const amountCents = Math.round((parseFloat($('#refund_amount').val()) || 0) * 100);
    const availableCents = Math.round((parseFloat($('#refund_amount').attr('max')) || 0) * 100);
    if (amountCents <= 0 || amountCents > availableCents) {
        lanzarMensaje(paymentUiText.refundValidation, 'alerta', 5000);
        return;
    }

    const button = $('#submit-refund-button');
    Swal.fire({
        icon: 'warning',
        title: paymentUiText.refundTitle,
        text: paymentUiText.refundConfirmation,
        showCancelButton: true,
        confirmButtonText: paymentUiText.refundConfirmButton,
        cancelButtonText: paymentUiText.dismissButton,
        reverseButtons: true
    }).then(function(result) {
        if (!result.isConfirmed) {
            return;
        }

        button.prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: 'processpayment_cash_manage.php',
            data: {
                action: 'refund',
                lead_id: $('#token').val(),
                amount: (amountCents / 100).toFixed(2),
                refund_platform: $('#refund_method').val()
            },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    window.location.reload();
                    return;
                }
                lanzarMensaje(response.description || paymentUiText.refundError, 'error', 5000);
                button.prop('disabled', false);
            },
            error: function(error) {
                const message = error.responseJSON ? error.responseJSON.description : paymentUiText.refundRequestError;
                lanzarMensaje(message, 'error', 5000);
                button.prop('disabled', false);
            }
        });
    });
});

</script>

<?php if ($PayPlatform == 'OPAY'){
        $stmt = $db->prepare("SELECT * FROM  opay_account");
        $stmt->execute();
        $opay_account = $stmt->fetch();
    ?>
    <script>
            function pago_t(){

            // Configuración Openpay
            OpenPay.setId('<?php echo $opay_account['Id'];?>');
            OpenPay.setApiKey('<?php echo $opay_account['PublicKey'];?>');
            OpenPay.setSandboxMode(true);
            OpenPay.deviceData.setup("payment-form", "deviceIdHiddenFieldName");


            // --- PROCESAR PAGO ---
            //$('#pay-button').on('click', function(e) {
            //    e.preventDefault();
                
                // 1. Referencia al botón para feedback visual
                var $btn = $('#pay-button');
            //    $btn.prop("disabled", true).text("Procesando...");

                // 2. Validación manual de campos requeridos (Nombre, Email, etc.)
                let valid = true;
                $('#payment-form input[required]').each(function() {
                    if ($(this).val().trim() === "") {
                        $(this).addClass('is-invalid'); // Clase de Bootstrap para error
                        valid = false;
                    } else {
                        $(this).removeClass('is-invalid');
                    }
                });

                if (!valid) {
                    //alert("Por favor completa los datos del cliente marcados como obligatorios.");
                    lanzarMensaje("<?= Trd(149) ?>","alerta",5000);
                    $btn.prop("disabled", false).text("Aplicar Pago");
                    return;
                }

                // 3. Crear Token con Openpay
                // extractFormAndCreate lee automáticamente los campos con 'data-openpay-card'
                OpenPay.token.extractFormAndCreate('payment-form', function(res) {
                    // --- CASO ÉXITO: Token generado ---
                    var token_id = res.data.id;
                    $('#token_id').val(token_id);

                    // Enviamos los datos al backend.php mediante AJAX
                    var datosFormulario = $('#payment-form').serialize();

                    $.ajax({
                        type: "POST",
                        url: "processpayment.php",
                        data: datosFormulario,
                        dataType: "json",
                        success: function(respuestaBackend) {
                            if(respuestaBackend.status === 'success') {
                                //alert("¡Pago Exitoso! ID de transacción: " + respuestaBackend.transaction_id);
                                $('#collapseForm').collapse('hide');
                                //alert("Pago procesado");
                                lanzarMensaje("<?= Trd(150) ?>","exito",5000);
                                render_pagos(respuestaBackend)
                                $btn.prop("disabled", false).text("Aplicar Pago");
                            //} else if (respuestaBackend.status === 'pending') {
                                // Manejo de 3D Secure (Si el banco pide autenticación extra)
                                //window.location.href = respuestaBackend.url;
                            }
                            $btn.prop("disabled", false).text("Aplicar Pago");                            
                        },
                        error: function(err) {
                            var errorMsg = err.responseJSON ? err.responseJSON.description : "Error interno en el servidor.";
                            //alert("Error en el cobro: " + errorMsg);
                            lanzarMensaje(`❌ ${errorMsg}`,"error",5000);
                            $btn.prop("disabled", false).text("Aplicar Pago");
                        }
                    });

                }, function(err) {
                    // --- CASO ERROR: Fallo al generar el token (ej. tarjeta inválida) ---
                    var desc = err.data.description != undefined ? err.data.description : err.message;
                    lanzarMensaje(`❌ ${desc}`,"error",5000);
                    $btn.prop("disabled", false).text("Aplicar Pago");
                });
            }
    </script>
<?php }
    else{

    $stmt = $db->prepare("SELECT * FROM  square_account");
    $stmt->execute();
    $square_account = $stmt->fetch(); 
    if($square_account['sandbox']=='1'){
        echo '<script type="text/javascript" src="https://sandbox.web.squarecdn.com/v1/square.js"></script>';
    }
    else{
        echo '<script type="text/javascript" src="https://web.squarecdn.com/v1/square.js"></script>';
    }    
?>
    <script>
        const appId = '<?php echo $square_account['Id'];?>';
        const locId = '<?php echo $square_account['LocalId'];?>';

        // Declaramos la variable 'card' en el scope superior para que todas las funciones la usen
        let card; 

        async function initSquare() {
            const payments = Square.payments(appId, locId);
            card = await payments.card(); // Asignamos a la variable global
            await card.attach('#card-container');
        }

        // Ahora esta función es GLOBAL y puede ser llamada por cualquier botón
        async function pago_t() {
            try {
                const result = await card.tokenize(); // Usa la variable 'card' global
                if (result.status === 'OK') {
                    await procesarPago(result.token);
                } else {
                    console.error('Error en tokenización:', result.errors);
                }
            } catch (e) {
                console.error('Error al tokenizar:', e);
            }
        }

        async function procesarPago(token) {
            $('#token_id').val(token);

            var datosFormulario = $('#payment-form').serialize();
            $.ajax({
                type: "POST",
                url: "processpayment_square.php",
                data: datosFormulario,
                dataType: "json",
                success: function(respuestaBackend) {
                    if(respuestaBackend.status === 'success') {
                        $('#collapseForm').collapse('hide');
                        lanzarMensaje("<?= Trd(151) ?>","exito",5000);
                        render_pagos(respuestaBackend)
                        $btn.prop("disabled", false).text("Aplicar Pago");
                    }
                },
                error: function(err) {
                    var errorMsg = err.responseJSON ? err.responseJSON.description : "Error interno.";
                    lanzarMensaje(`❌ ${errorMsg}`,"error",5000);
                    $btn.prop("disabled", false).text("Aplicar Pago");                        
                }
            });
        }

        initSquare();
    </script>
<?php }
?>