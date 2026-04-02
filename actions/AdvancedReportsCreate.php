<?php declare(strict_types = 1);

namespace AdvancedReports\Actions;

use CAction;
use CControllerResponseData;
use API;

/**
 * AdvancedReportsCreate - Processa criação e geração de novo relatório
 * Valida dados, chama processador e gera PDF
 */
class AdvancedReportsCreate extends CAction {

	public function init(): void {
		$this->disableSIDValidation();
	}

	public function execute(): void {
		$hostId = $this->getInput('hostid');
		$from = (int) $this->getInput('from', time() - 86400 * 7); // Padrão: últimos 7 dias
		$till = (int) $this->getInput('till', time());

		if (!$hostId) {
			$this->setResponse(new \CControllerResponseData([
				'error' => 'Host ID é obrigatório'
			]));
			return;
		}

		try {
			// Valida datas
			if ($from >= $till) {
				throw new \Exception('Data inicial não pode ser maior que data final');
			}

			if (($till - $from) > 86400 * 90) {
				throw new \Exception('Relatório não pode exceder 90 dias');
			}

			// Obtém dados do host via API
			$host = API::Host()->get([
				'hostids' => $hostId,
				'output' => ['hostid', 'host', 'name', 'description'],
				'selectInterfaces' => ['ip'],
				'selectGroups' => ['name']
			]);

			if (empty($host)) {
				throw new \Exception('Host não encontrado');
			}

			$host = reset($host);

			// Obtém itens do host
			$items = API::Item()->get([
				'hostids' => $hostId,
				'output' => ['itemid', 'key_', 'name', 'value_type', 'units', 'lastvalue'],
				'filter' => ['status' => ITEM_STATUS_ACTIVE],
				'selectHosts' => ['hostid', 'name'],
				'limit' => 100
			]);

			// Simula processamento de relatório
			$report_data = [
				'host' => $host,
				'items' => $items,
				'period' => [
					'from' => date('Y-m-d H:i:s', $from),
					'till' => date('Y-m-d H:i:s', $till),
					'from_timestamp' => $from,
					'till_timestamp' => $till,
				],
				'generated_at' => date('Y-m-d H:i:s'),
				'status' => 'success',
			];

			// Aqui você poderia salvar o relatório no banco de dados e gerar o PDF
			// Por enquanto, apenas retorna os dados

			$this->setResponse(new CControllerResponseData($report_data));

		} catch (\Exception $e) {
			$this->setResponse(new CControllerResponseData([
				'error' => $e->getMessage(),
				'status' => 'error'
			]));
		}
	}
}
