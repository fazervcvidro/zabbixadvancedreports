<div class="content">
	<div class="page-header">
		<h1>Relatório Gerado</h1>
		<a href="zabbix.php?action=advanced_reports" class="btn btn-secondary">← Voltar</a>
	</div>

	<?php if ($data['status'] === 'success'): ?>
		<div class="success-message">
			✓ Relatório gerado com sucesso!
		</div>

		<div class="report-container">
			<!-- Informações do Host -->
			<div class="report-section">
				<h2>Informações do Host</h2>
				<table class="info-table">
					<tr>
						<td class="label">Nome do Host:</td>
						<td><?php echo htmlspecialchars($data['host']['name']); ?></td>
					</tr>
					<tr>
						<td class="label">Host ID:</td>
						<td><?php echo $data['host']['hostid']; ?></td>
					</tr>
					<?php if (!empty($data['host']['selectInterfaces'])): ?>
						<tr>
							<td class="label">IP:</td>
							<td><?php echo htmlspecialchars($data['host']['selectInterfaces'][0]['ip']); ?></td>
						</tr>
					<?php endif; ?>
					<?php if (!empty($data['host']['selectGroups'])): ?>
						<tr>
							<td class="label">Grupos:</td>
							<td>
								<?php foreach ($data['host']['selectGroups'] as $group): ?>
									<span class="badge"><?php echo htmlspecialchars($group['name']); ?></span>
								<?php endforeach; ?>
							</td>
						</tr>
					<?php endif; ?>
				</table>
			</div>

			<!-- Período do Relatório -->
			<div class="report-section">
				<h2>Período</h2>
				<table class="info-table">
					<tr>
						<td class="label">De:</td>
						<td><?php echo $data['period']['from']; ?></td>
					</tr>
					<tr>
						<td class="label">Até:</td>
						<td><?php echo $data['period']['till']; ?></td>
					</tr>
					<tr>
						<td class="label">Gerado em:</td>
						<td><?php echo $data['generated_at']; ?></td>
					</tr>
				</table>
			</div>

			<!-- Itens Monitorados -->
			<div class="report-section">
				<h2>Itens Monitorados (<?php echo count($data['items']); ?>)</h2>
				<table class="data-table">
					<thead>
						<tr>
							<th>Nome do Item</th>
							<th>Chave</th>
							<th>Tipo</th>
							<th>Último Valor</th>
							<th>Unidade</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach (array_slice($data['items'], 0, 20) as $item): ?>
							<tr>
								<td><?php echo htmlspecialchars($item['name']); ?></td>
								<td class="monospace"><?php echo htmlspecialchars($item['key_']); ?></td>
								<td><?php echo $this->getItemTypeName($item['value_type']); ?></td>
								<td><?php echo htmlspecialchars($item['lastvalue'] ?? 'N/A'); ?></td>
								<td><?php echo htmlspecialchars($item['units'] ?? '-'); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<?php if (count($data['items']) > 20): ?>
					<p class="text-muted">... e mais <?php echo count($data['items']) - 20; ?> itens</p>
				<?php endif; ?>
			</div>

			<!-- Ações -->
			<div class="report-actions">
				<form method="post" action="zabbix.php?action=advanced_reports.download" style="display:inline;">
					<input type="hidden" name="sid" value="<?php echo SID; ?>">
					<input type="hidden" name="hostid" value="<?php echo $data['host']['hostid']; ?>">
					<input type="hidden" name="from" value="<?php echo $data['period']['from_timestamp']; ?>">
					<input type="hidden" name="till" value="<?php echo $data['period']['till_timestamp']; ?>">
					<button type="submit" class="btn btn-primary btn-lg">
						📥 Baixar PDF
					</button>
				</form>
				<a href="zabbix.php?action=advanced_reports" class="btn btn-secondary">Novo Relatório</a>
			</div>
		</div>

	<?php else: ?>
		<div class="error-message">
			✗ Erro ao gerar relatório: <?php echo htmlspecialchars($data['error']); ?>
		</div>
		<a href="zabbix.php?action=advanced_reports" class="btn btn-secondary">Voltar</a>
	<?php endif; ?>
</div>

<style>
.content {
	padding: 20px;
}

.page-header {
	display: flex;
	justify-content: space-between;
	align-items: center;
	margin-bottom: 30px;
	border-bottom: 2px solid #1976d2;
	padding-bottom: 15px;
}

.page-header h1 {
	margin: 0;
	color: #1976d2;
}

.success-message {
	background-color: #c8e6c9;
	border: 1px solid #4caf50;
	color: #2e7d32;
	padding: 15px;
	border-radius: 4px;
	margin-bottom: 20px;
	font-weight: bold;
}

.error-message {
	background-color: #ffcdd2;
	border: 1px solid #f44336;
	color: #b71c1c;
	padding: 15px;
	border-radius: 4px;
	margin-bottom: 20px;
	font-weight: bold;
}

.report-container {
	max-width: 1200px;
	margin: 0 auto;
}

.report-section {
	background: white;
	padding: 20px;
	margin-bottom: 20px;
	border: 1px solid #ddd;
	border-radius: 4px;
	box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.report-section h2 {
	margin-top: 0;
	color: #1976d2;
	border-bottom: 2px solid #e0e0e0;
	padding-bottom: 10px;
}

.info-table {
	width: 100%;
	border-collapse: collapse;
}

.info-table tr {
	border-bottom: 1px solid #eee;
}

.info-table tr:last-child {
	border-bottom: none;
}

.info-table td {
	padding: 10px;
}

.label {
	font-weight: bold;
	color: #333;
	width: 150px;
	background-color: #f5f5f5;
}

.badge {
	display: inline-block;
	background-color: #1976d2;
	color: white;
	padding: 3px 8px;
	border-radius: 12px;
	font-size: 12px;
	margin-right: 5px;
}

.data-table {
	width: 100%;
	border-collapse: collapse;
	margin-top: 10px;
}

.data-table thead {
	background-color: #f5f5f5;
}

.data-table th,
.data-table td {
	padding: 10px;
	text-align: left;
	border-bottom: 1px solid #ddd;
}

.data-table th {
	background-color: #e3f2fd;
	font-weight: bold;
	color: #1976d2;
}

.monospace {
	font-family: 'Courier New', monospace;
	font-size: 12px;
	color: #666;
}

.text-muted {
	color: #999;
	font-size: 14px;
	font-style: italic;
	margin-top: 10px;
}

.report-actions {
	text-align: center;
	padding: 20px;
	background: #f9f9f9;
	border-radius: 4px;
	margin-top: 20px;
}

.btn {
	padding: 10px 20px;
	border: none;
	border-radius: 4px;
	cursor: pointer;
	font-size: 14px;
	text-decoration: none;
	display: inline-block;
	margin: 0 10px;
}

.btn-primary {
	background-color: #1976d2;
	color: white;
	font-size: 16px;
	padding: 12px 30px;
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

.btn-lg {
	padding: 15px 40px;
	font-size: 16px;
}
</style>

<?php
// Função helper para obter nome do tipo de item
function getItemTypeName($valueType) {
	$types = [
		0 => 'Float',
		1 => 'Integer',
		2 => 'String',
		3 => 'Log',
		4 => 'Binary'
	];
	return $types[$valueType] ?? 'Unknown';
}
?>
