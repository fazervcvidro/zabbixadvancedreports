/**
 * Advanced Reports Module - JavaScript
 * Funcionalidades do lado do cliente
 */

document.addEventListener('DOMContentLoaded', function() {
	initializeReportForm();
	initializeEventHandlers();
});

/**
 * Inicializa o formulário de relatório
 */
function initializeReportForm() {
	const form = document.getElementById('reportForm');

	if (form) {
		// Define datas padrão
		const today = new Date();
		const sevenDaysAgo = new Date(today.getTime() - 7 * 24 * 60 * 60 * 1000);

		const fromInput = document.getElementById('from');
		const tillInput = document.getElementById('till');

		if (fromInput) {
			fromInput.value = formatDateTimeLocal(sevenDaysAgo);
		}

		if (tillInput) {
			tillInput.value = formatDateTimeLocal(today);
		}

		// Validação ao enviar
		form.addEventListener('submit', function(e) {
			if (!validateReportForm()) {
				e.preventDefault();
			}
		});
	}
}

/**
 * Valida o formulário de relatório
 */
function validateReportForm() {
	const hostSelect = document.getElementById('hostid');
	const fromInput = document.getElementById('from');
	const tillInput = document.getElementById('till');

	// Validar host
	if (!hostSelect || !hostSelect.value) {
		alert('⚠️ Por favor, selecione um host');
		return false;
	}

	// Validar datas
	if (!fromInput || !fromInput.value) {
		alert('⚠️ Por favor, selecione a data inicial');
		return false;
	}

	if (!tillInput || !tillInput.value) {
		alert('⚠️ Por favor, selecione a data final');
		return false;
	}

	const from = new Date(fromInput.value);
	const till = new Date(tillInput.value);

	if (from >= till) {
		alert('⚠️ A data inicial deve ser menor que a data final');
		return false;
	}

	// Validar período máximo (90 dias)
	const maxDays = 90;
	const daysDiff = Math.floor((till - from) / (1000 * 60 * 60 * 24));

	if (daysDiff > maxDays) {
		alert(`⚠️ O período máximo é ${maxDays} dias. Você selecionou ${daysDiff} dias.`);
		return false;
	}

	return true;
}

/**
 * Configurar manipuladores de eventos
 */
function initializeEventHandlers() {
	// Botão de download
	const downloadButtons = document.querySelectorAll('[data-action="download"]');
	downloadButtons.forEach(btn => {
		btn.addEventListener('click', function(e) {
			e.preventDefault();
			downloadReport(this.dataset.reportId);
		});
	});

	// Botão de deletar
	const deleteButtons = document.querySelectorAll('[data-action="delete"]');
	deleteButtons.forEach(btn => {
		btn.addEventListener('click', function(e) {
			e.preventDefault();
			if (confirm('Tem certeza que deseja deletar este relatório?')) {
				deleteReport(this.dataset.reportId);
			}
		});
	});
}

/**
 * Formata data para input datetime-local
 */
function formatDateTimeLocal(date) {
	const year = date.getFullYear();
	const month = String(date.getMonth() + 1).padStart(2, '0');
	const day = String(date.getDate()).padStart(2, '0');
	const hours = String(date.getHours()).padStart(2, '0');
	const minutes = String(date.getMinutes()).padStart(2, '0');

	return `${year}-${month}-${day}T${hours}:${minutes}`;
}

/**
 * Baixa um relatório em PDF
 */
function downloadReport(reportId) {
	// Simples, o form já cuida do download
	console.log('Baixando relatório: ' + reportId);
}

/**
 * Deleta um relatório
 */
function deleteReport(reportId) {
	// Implemente a lógica de deletion
	console.log('Deletando relatório: ' + reportId);
	// fetch('/api/reports/' + reportId, { method: 'DELETE' })
	// .then(response => response.json())
	// .then(data => {
	//   console.log('Relatório deletado:', data);
	//   location.reload();
	// });
}

/**
 * Formata um número como percentual
 */
function formatPercent(value, decimals = 2) {
	return (value * 100).toFixed(decimals) + '%';
}

/**
 * Formata bytes para unidade legível
 */
function formatBytes(bytes) {
	const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
	if (bytes === 0) return '0 B';

	const k = 1024;
	const i = Math.floor(Math.log(bytes) / Math.log(k));

	return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Formata um timestamp para data legível
 */
function formatDate(timestamp) {
	const date = new Date(timestamp * 1000);
	return date.toLocaleString('pt-BR');
}

/**
 * Show notificação
 */
function showNotification(message, type = 'info') {
	const notification = document.createElement('div');
	notification.className = `notification notification-${type}`;
	notification.textContent = message;

	document.body.appendChild(notification);

	setTimeout(() => {
		notification.classList.add('show');
	}, 10);

	setTimeout(() => {
		notification.classList.remove('show');
		setTimeout(() => notification.remove(), 300);
	}, 5000);
}

/**
 * Inicializa tabelas com paginação
 */
function initializeDataTable(tableId) {
	const table = document.getElementById(tableId);
	if (!table) return;

	// Simples paginação
	const rows = table.querySelectorAll('tbody tr');
	const perPage = 20;
	const totalPages = Math.ceil(rows.length / perPage);

	rows.forEach((row, index) => {
		if (index >= perPage) {
			row.style.display = 'none';
		}
	});

	// Adicionar controles de paginação
	if (totalPages > 1) {
		const pagination = document.createElement('div');
		pagination.className = 'pagination';

		for (let i = 1; i <= Math.min(totalPages, 5); i++) {
			const btn = document.createElement('button');
			btn.textContent = i;
			btn.className = i === 1 ? 'active' : '';
			btn.addEventListener('click', () => goToPage(tableId, i, perPage));
			pagination.appendChild(btn);
		}

		table.parentElement.appendChild(pagination);
	}
}

/**
 * Navega para página específica
 */
function goToPage(tableId, page, perPage) {
	const table = document.getElementById(tableId);
	const rows = table.querySelectorAll('tbody tr');
	const start = (page - 1) * perPage;
	const end = start + perPage;

	rows.forEach((row, index) => {
		row.style.display = (index >= start && index < end) ? '' : 'none';
	});

	// Atualizar botões de paginação
	const paginationBtns = document.querySelectorAll('.pagination button');
	paginationBtns.forEach(btn => {
		btn.classList.remove('active');
		if (parseInt(btn.textContent) === page) {
			btn.classList.add('active');
		}
	});
}

/**
 * Exporta tabela para CSV
 */
function exportTableToCSV(tableId, filename = 'export.csv') {
	const table = document.getElementById(tableId);
	let csv = [];

	// Headers
	const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent);
	csv.push(headers.join(','));

	// Rows
	Array.from(table.querySelectorAll('tbody tr')).forEach(row => {
		const cells = Array.from(row.querySelectorAll('td')).map(td => {
			let text = td.textContent.trim();
			// Escapar aspas e envolver em aspas se necessário
			text = text.includes(',') ? `"${text}"` : text;
			return text;
		});
		csv.push(cells.join(','));
	});

	// Download
	const csvContent = csv.join('\n');
	const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
	const link = document.createElement('a');
	const url = URL.createObjectURL(blob);

	link.setAttribute('href', url);
	link.setAttribute('download', filename);
	link.style.visibility = 'hidden';

	document.body.appendChild(link);
	link.click();
	document.body.removeChild(link);
}
