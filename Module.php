<?php declare(strict_types = 1);

namespace AdvancedReports;

use Zabbix\Core\CModule;

class Module extends CModule {

	/**
	 * Inicializa o módulo Advanced Reports
	 * Registra ações e menus no frontend do Zabbix
	 */
	public function init(): void {
		// Registra a ação principal do módulo
		$this->addAction('advanced_reports', [
			'class' => Actions\AdvancedReportsView::class
		]);

		// Registra ação para criar relatório
		$this->addAction('advanced_reports.create', [
			'class' => Actions\AdvancedReportsCreate::class
		]);

		// Registra ação para download do PDF
		$this->addAction('advanced_reports.download', [
			'class' => Actions\AdvancedReportsDownload::class
		]);
	}

	/**
	 * Hook executado antes da ação
	 * Útil para validações e configurações globais
	 */
	public function onBeforeAction(): void {
		// Aqui podemos adicionar verificações de permissão, inicializações globais, etc.
	}

	/**
	 * Hook executado após a ação
	 * Útil para limpeza de recursos
	 */
	public function onTerminate(): void {
		// Limpeza de recursos se necessário
	}
}
