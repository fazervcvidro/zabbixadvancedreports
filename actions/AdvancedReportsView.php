<?php declare(strict_types = 1);

namespace AdvancedReports\Actions;

use CAction;
use API;

/**
 * AdvancedReportsView - Exibe a interface principal de relatórios
 * Mostra lista de hosts e opções para gerar relatórios
 */
class AdvancedReportsView extends CAction {

	public function init(): void {
		// Inicialização da ação
	}

	public function execute(): void {
		// Obtém lista de hosts via API do Zabbix (já integrada)
		$hosts = API::Host()->get([
			'output' => ['hostid', 'host', 'name'],
			'filter' => ['status' => HOST_STATUS_MONITORED],
			'selectInterfaces' => ['interfaceid', 'ip', 'type'],
			'selectGroups' => ['groupid', 'name'],
			'limit' => 100
		]);

		$data = [
			'hosts' => $hosts,
			'page_total' => count($hosts),
			'title' => 'Advanced Reports - Gerador de Relatórios',
		];

		$this->setResponse(new \CControllerResponseData($data));
	}
}
