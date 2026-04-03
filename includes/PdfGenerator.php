<?php declare(strict_types = 1);

namespace ZabbixAdvancedReports\Includes;

/**
 * PdfGenerator - Gera PDFs com layout PRTG
 * Usa TCPDF para gerar arquivos PDF
 */
class PdfGenerator {

	private object $pdf;
	private string $pageTitle;
	private array $reportData;

	public function __construct(string $pageTitle = 'Advanced Reports') {
		$this->pageTitle = $pageTitle;
		$this->reportData = [];
	}

	/**
	 * Inicializa o PDF com TCPDF
	 */
	public function initialize(string $title, string $subject = ''): void {
		// Detecta TCPDF disponível
		if (!class_exists('\TCPDF')) {
			$paths = [
				__DIR__ . '/../../../share/php/reporting/tcpdf.php',
				__DIR__ . '/../vendor/tcpdf/tcpdf.php',
				__DIR__ . '/../../vendor/tcpdf/tcpdf.php',
				__DIR__ . '/../../../reporting/tcpdf.php'
			];

			$found = false;
			foreach ($paths as $path) {
				if (file_exists($path)) {
					require_once $path;
					$found = true;
					break;
				}
			}

			if (!$found || !class_exists('\TCPDF')) {
				throw new \Exception('TCPDF não encontrado. Instale TCPDF ou configure o caminho correto.');
			}
		}

		$this->pdf = new class extends \TCPDF {
			public function Header() {
				$this->SetFont('helvetica', 'B', 16);
				$this->Cell(0, 10, 'Advanced Reports', 0, 1, 'C');
				$this->Ln(5);
			}

			public function Footer() {
				$this->SetY(-15);
				$this->SetFont('helvetica', '', 8);
				$this->Cell(0, 10, 'Página ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(),
					0, 0, 'C');
			}
		};

		$this->pdf->SetCreator('Advanced Reports Module');
		$this->pdf->SetAuthor('Zabbix');
		$this->pdf->SetTitle($title);
		$this->pdf->SetSubject($subject);
		$this->pdf->SetDefaultMonospacedFont(\PDF_FONT_MONOSPACED);
		$this->pdf->SetMargins(15, 20, 15);
		$this->pdf->SetAutoPageBreak(true, 15);
		$this->pdf->AddPage();
		$this->pdf->SetFont('helvetica', '', 10);
	}

	/**
	 * Adiciona uma tabela de dados ao PDF
	 */
	public function addTable(array $headers, array $data, string $title = ''): void {
		if (!isset($this->pdf)) {
			throw new \Exception('PDF não foi inicializado. Chame initialize() primeiro.');
		}

		// Adiciona título da tabela
		if (!empty($title)) {
			$this->pdf->SetFont('helvetica', 'B', 12);
			$this->pdf->Cell(0, 8, $title, 0, 1);
			$this->pdf->Ln(2);
		}

		// Headers
		$this->pdf->SetFont('helvetica', 'B', 10);
		$this->pdf->SetFillColor(41, 128, 185);
		$this->pdf->SetTextColor(255, 255, 255);

		$colWidth = 190 / count($headers);

		foreach ($headers as $header) {
			$this->pdf->Cell($colWidth, 8, substr($header, 0, 20), 1, 0, 'C', true);
		}
		$this->pdf->Ln();

		// Dados
		$this->pdf->SetFont('helvetica', '', 9);
		$this->pdf->SetTextColor(0, 0, 0);
		$fill = false;

		foreach ($data as $row) {
			foreach ($headers as $header) {
				$value = isset($row[$header]) ? (string) $row[$header] : '';
				$this->pdf->Cell($colWidth, 7, substr($value, 0, 25), 1, 0, 'L', $fill);
			}
			$this->pdf->Ln();
			$fill = !$fill;
		}

		$this->pdf->Ln(5);
	}

	/**
	 * Adiciona informações de KPI (disponibilidade, etc)
	 */
	public function addKpiSection(array $kpis): void {
		if (!isset($this->pdf)) {
			throw new \Exception('PDF não foi inicializado. Chame initialize() primeiro.');
		}

		$this->pdf->SetFont('helvetica', 'B', 12);
		$this->pdf->Cell(0, 8, 'Key Performance Indicators', 0, 1);
		$this->pdf->Ln(5);

		$this->pdf->SetFont('helvetica', '', 10);
		$colWidth = 95;

		foreach ($kpis as $label => $value) {
			$this->pdf->SetFillColor(200, 220, 240);
			$this->pdf->Cell($colWidth, 10, $label . ':', 1, 0, 'L', true);
			$this->pdf->Cell($colWidth, 10, (string) $value, 1, 1, 'C', false);
		}

		$this->pdf->Ln(5);
	}

	/**
	 * Retorna o conteúdo do PDF como string
	 */
	public function getOutput(): string {
		if (!isset($this->pdf)) {
			throw new \Exception('PDF não foi inicializado.');
		}

		return $this->pdf->Output('', 'S');
	}

	/**
	 * Salva o PDF em arquivo
	 */
	public function save(string $filePath): bool {
		if (!isset($this->pdf)) {
			throw new \Exception('PDF não foi inicializado.');
		}

		$dir = dirname($filePath);
		if (!is_dir($dir)) {
			mkdir($dir, 0755, true);
		}

		$this->pdf->Output($filePath, 'F');
		return file_exists($filePath);
	}
}
