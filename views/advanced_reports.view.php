<?php declare(strict_types = 1);

/**
 * @var CView $this
 * @var array $data
 */

$this->includeJsFile('advanced_reports.js');

$widget = new CWidget();
$widget->setTitle(_('Advanced Reports'));

$form = new CForm();
$form->setId('reportForm');
$form->setAction('zabbix.php?action=advanced_reports.create');

$form->addItem(new CInput('hidden', 'sid', get_cookie('zbx_sessionid')));

// Host selection
$hostSelect = new CSelect('hostid');
$hostSelect->setId('hostid');
$hostSelect->addOption(new CSelectOption('', _('-- Selecione um host --')));
if (!empty($data['hosts'])) {
    foreach ($data['hosts'] as $host) {
        $hostSelect->addOption(new CSelectOption($host['hostid'], $host['name']));
    }
}
$hostSelect->setAttribute('required', 'required');

$form->addItem([
    new CFormList()
        ->addRow(_('Host'), $hostSelect)
        ->addRow(_('Data Inicial'),
            (new CTextBox('from'))
                ->setId('from')
                ->setAttribute('type', 'datetime-local')
                ->setAttribute('required', 'required')
                ->setValue(date('Y-m-d\T00:00:00', time() - 86400 * 7))
        )
        ->addRow(_('Data Final'),
            (new CTextBox('till'))
                ->setId('till')
                ->setAttribute('type', 'datetime-local')
                ->setAttribute('required', 'required')
                ->setValue(date('Y-m-d\TH:i:s'))
        )
]);

$form->addItem(new CFormActions([
    new CSubmit('generate', _('Gerar Relatório')),
    new CButton('reset', _('Limpar'))
]));

$widget->addItem([
    new CDiv(_('Gerador de Relatórios Avançados em PDF do Zabbix')),
    $form,
    new CDiv([
        new CIcon('icon-info-circle'),
        ' ',
        _('Relatórios podem ter até 90 dias de histórico.')
    ])->addClass(ZBX_STYLE_MSG_INFO)
]);

$widget->show();

		<!-- Relatórios recentes (simulado) -->
		<div class="recent-reports">
			<h2>Últimos Relatórios</h2>
			<table class="table table-striped">
				<thead>
					<tr>
						<th>Host</th>
						<th>Período</th>
						<th>Gerado em</th>
						<th>Ações</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td>Zabbix Server</td>
						<td>Últimos 7 dias</td>
						<td><?php echo date('d/m/Y H:i'); ?></td>
						<td>
							<a href="#" class="btn btn-sm btn-info">Download</a>
							<a href="#" class="btn btn-sm btn-danger">Deletar</a>
						</td>
					</tr>
					<tr>
						<td>Host Banco</td>
						<td>Últimos 30 dias</td>
						<td><?php echo date('d/m/Y H:i', time() - 86400); ?></td>
						<td>
							<a href="#" class="btn btn-sm btn-info">Download</a>
							<a href="#" class="btn btn-sm btn-danger">Deletar</a>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
</div>

<style>
.content {
	padding: 20px;
	margin: 0;
}

.page-header {
	margin-bottom: 30px;
	border-bottom: 2px solid #1976d2;
	padding-bottom: 15px;
}

.page-header h1 {
	margin: 0;
	color: #1976d2;
	font-size: 28px;
}

.subtitle {
	margin: 5px 0 0 0;
	color: #666;
	font-size: 14px;
}

.container {
	max-width: 1200px;
	margin: 0 auto;
}

.form-section {
	background: #f5f5f5;
	padding: 20px;
	border-radius: 5px;
	margin-bottom: 30px;
	border: 1px solid #ddd;
}

.form-section h2 {
	margin-top: 0;
	color: #333;
}

.form-group {
	margin-bottom: 15px;
}

.form-group label {
	display: block;
	margin-bottom: 5px;
	color: #333;
	font-weight: bold;
}

.form-control {
	width: 100%;
	padding: 8px;
	border: 1px solid #ccc;
	border-radius: 4px;
	font-size: 14px;
	box-sizing: border-box;
}

.form-row {
	display: flex;
	gap: 20px;
	margin-bottom: 15px;
}

.form-row .form-group {
	flex: 1;
	margin-bottom: 0;
}

.form-actions {
	margin-top: 20px;
	display: flex;
	gap: 10px;
}

.btn {
	padding: 10px 20px;
	border: none;
	border-radius: 4px;
	cursor: pointer;
	font-size: 14px;
	text-decoration: none;
	display: inline-block;
}

.btn-primary {
	background-color: #1976d2;
	color: white;
}

.btn-primary:hover {
	background-color: #1565c0;
}

.btn-secondary {
	background-color: #757575;
	color: white;
}

.btn-secondary:hover {
	background-color: #616161;
}

.btn-sm {
	padding: 5px 10px;
	font-size: 12px;
}

.btn-info {
	background-color: #0288d1;
	color: white;
}

.btn-danger {
	background-color: #f44336;
	color: white;
}

.info-box {
	background-color: #e3f2fd;
	border-left: 4px solid #1976d2;
	padding: 12px;
	margin-top: 20px;
	border-radius: 4px;
	color: #0d47a1;
}

.recent-reports {
	background: white;
	padding: 20px;
	border-radius: 5px;
	border: 1px solid #ddd;
}

.table {
	width: 100%;
	border-collapse: collapse;
	margin-top: 15px;
}

.table thead {
	background-color: #f5f5f5;
}

.table th,
.table td {
	padding: 12px;
	text-align: left;
	border-bottom: 1px solid #ddd;
}

.table-striped tbody tr:nth-child(odd) {
	background-color: #f9f9f9;
}
</style>
