# Arquitetura Técnica - Advanced Reports

## Visão Geral

O módulo **Advanced Reports** segue a arquitetura oficial de módulos do Zabbix 7.0, utilizando:

- **Camada de Apresentação**: Views PHP + CSS + JavaScript
- **Camada de Controle**: Actions (Controllers)
- **Camada de Negócio**: Processors e Generators
- **Camada de Dados**: DatabaseManager com acesso direto ao banco

## Fluxo de Execução

```
1. Usuário acessa: Zabbix Menu > Advanced Reports
   ↓
2. Zabbix carrega: Module.php (inicializa ações)
   ↓
3. Requisição routed para: AdvancedReportsView (ação padrão)
   ↓
4. View renderiza: advanced_reports.view.php (interface de seleção)
   ↓
5. Usuário escolhe: Host + Período e clica "Gerar"
   ↓
6. POST enviado para: AdvancedReportsCreate (ação)
   ↓
7. Action executa:
   - Valida entrada
   - Chama DatabaseManager para obter dados
   - Chama ReportProcessor para calcular KPIs
   - Chama PdfGenerator para criar PDF
   ↓
8. Resultado renderizado: advanced_reports.create.php
   ↓
9. Usuário clica "Download PDF"
   ↓
10. AdvancedReportsDownload envia arquivo PDF
```

## Componentes Principais

### 1. Módulo (manifest.json + Module.php)

**manifest.json**
- Define metadados do módulo
- Registra ações (actions)
- Vincula views e assets
- Obrigatório para reconhecimento Zabbix

**Module.php**
- Estende `CModule` (classe padrão Zabbix)
- Hooks: `init()`, `onBeforeAction()`, `onTerminate()`
- Inicializa actions e valida permissões

### 2. Ações (Actions/)

Herdam de `CAction` (padrão Zabbix):

#### `AdvancedReportsView`
- **Função**: Exibir interface principal
- **Entrada**: Nenhuma
- **Saída**: Lista de hosts via `API::Host()->get()`
- **View**: `advanced_reports.view.php`

#### `AdvancedReportsCreate`
- **Função**: Gerar relatório
- **Entrada**: `hostid`, `from`, `till` (timestamps)
- **Validação**: Datas, período máximo 90 dias
- **Processo**:
  1. Obtém host e items via API Zabbix
  2. Chama DatabaseManager para histórico
  3. Chama ReportProcessor para calcular stats
  4. Prepara dados para PDF
- **Saída**: Dados do relatório (JSON ou HTML)

#### `AdvancedReportsDownload`
- **Função**: Enviar PDF para download
- **Entrada**: Report ID ou host+período
- **Saída**: Arquivo binário PDF
- **Headers**: `Content-Type: application/pdf`

### 3. Views (views/)

Arquivos PHP que renderizam HTML:

#### `advanced_reports.view.php`
```
┌─────────────────────────────────┐
│  Cabeçalho                      │
│  "Advanced Reports"             │
├─────────────────────────────────┤
│  FORMULÁRIO DE GERAÇÃO          │
│  ├─ [Dropdown] Host             │
│  ├─ [DataTime] De               │
│  ├─ [DataTime] Até              │
│  └─ [Button] Gerar              │
├─────────────────────────────────┤
│  RELATÓRIOS RECENTES (tabela)   │
│  ├─ Host │ Período │ Data │ ... │
┗─────────────────────────────────┘
```

#### `advanced_reports.create.php`
```
┌─────────────────────────────────┐
│  "Relatório Gerado"             │
├─────────────────────────────────┤
│  ✓ Sucesso [ou] ✗ Erro          │
├─────────────────────────────────┤
│  INFORMAÇÕES DO HOST            │
│  Nome │ ID │ IP │ Grupos        │
├─────────────────────────────────┤
│  PERÍODO                        │
│  De: ... | Até: ... | Gerado: ..│
├─────────────────────────────────┤
│  ITENS (20 de N)                │
│  Nome │ Chave │ Tipo │ Valor    │
├─────────────────────────────────┤
│  [📥 Baixar PDF] [Novo]         │
└─────────────────────────────────┘
```

### 4. Gerenciadores (includes/)

#### `DatabaseManager.php`
Encapsula acesso ao banco de dados Zabbix:

```php
public function getHosts($limit, $offset)          // SELECT hosts
public function getHost($hostId)                   // SELECT host WHERE hostid=
public function getHostItems($hostId, $limit)      // SELECT items WHERE hostid=
public function getItemHistory($itemId, $from, $till, $limit)  // SELECT history
public function getItemTrends($itemId, $from, $till, $limit)   // SELECT trends
public function getHostEvents($hostId, $from, $till, $limit)   // SELECT events
public function getHostProblems($hostId, $severity)            // SELECT problem
public function getHostAvailability($hostId, $from, $till)     // CALC uptime%
```

**Detalhes técnicos:**
- Usa PDO para múltiplos BDs
- Detecta tipo (MySQL/PostgreSQL) automaticamente
- Prepared statements para segurança
- Limite de 10.000 pontos de histórico (performance)

#### `ConfigManager.php`
Lê configurações do `zabbix_server.conf`:

```php
public function get($key, $default)        // Obter valor de config
public function getDatabaseConfig()        // Returns array com dados BD
public function getDatabaseType()          // 'mysql' ou 'postgresql'
public function getReportConfig()          // LogFile, PidFile, DebugLevel
```

**Parse:**
- Lê arquivo `/etc/zabbix/zabbix_server.conf`
- Ignora comentários (#)
- Format: `KEY=VALUE`
- Remove aspas

#### `ReportProcessor.php`
Processa dados para gerar estatísticas:

```php
public function processItemData($itemId, $from, $till)
              → statísticas completas de um item

public function calculateStatistics($data)
              → min, max, avg, median, stddev, p95, p99

public function processHostAvailability($hostId, $from, $till)
              → uptime %, downtime %, total eventos

public function processHostEvents($hostId, $from, $till)
              → eventos agrupados por severidade

public function formatValue($value, $unit)
              → "123.45 ms", "99.5%", "1.2 GB"

public function formatBytes($bytes)
              → "1.2 MB" (converte automaticamente)
```

**Cálculos:**
- **Mediana**: índice do meio em array ordenado
- **Stddev**: √(Σ(x - μ)² / n)
- **Percentis**: valor em posição p% × n
- **Disponibilidade**: (up_count / total) × 100

#### `PdfGenerator.php`
Gera arquivos PDF:

```php
public function initialize($title, $subject)
public function addTable($headers, $data, $title)
public function addKpiSection($kpis)
public function getOutput(): string
public function save($filePath): bool
```

**Opções:**
- A4 Portrait (210 × 297 mm)
- Margens: 15/20/15 (mm)
- Fonte: Helvetica (padrão TCPDF)
- Cores: Tema corporativo azul (#1976d2)

## Fluxo de Dados

### Exemplo: Gerar relatório de "Zabbix Server" (últimos 7 dias)

```
1. Usuário seleciona:
   hostid = "10084" (Zabbix Server)
   from = 1704067200 (seg 7 dias atrás)
   till = 1704672000 (seg hoje)

2. AdvancedReportsCreate::execute()
   ├─ API::Host()->get(['hostids' => '10084'])
   │  → retorna: {hostid, host, name, ip, groups}
   │
   ├─ API::Item()->get(['hostids' => '10084'])
   │  → retorna: array de items [{itemid, key_, name, ...}]
   │
   └─ Para cada item:
      ├─ $db->getItemHistory('10084_0', 1704067200, 1704672000)
      │  → SQL: SELECT clock, value FROM history WHERE ...
      │  → retorna: [{timestamp, value}, ...]
      │
      ├─ $processor->calculateStatistics($history)
      │  → calcula: min, max, avg, median, stddev, p95, p99
      │  → retorna: array de estatísticas
      │
      └─ Adiciona a $report_data

3. ReportProcessor::processHostAvailability()
   ├─ $db->getHostAvailability('10084', ...)
   │  → SQL: SELECT COUNT(*) FROM events WHERE ... AND value IN (0, 1)
   │
   └─ calcula: uptime = up_count / total × 100

4. PdfGenerator::initialize('Zabbix Server Report')
   ├─ new TCPDF()
   ├─ setTitle, setAuthor, setMargins
   └─ addPage()

5. Para cada item processado:
   ├─ $pdf->addTable(['Timestamp', 'Valor'], $history_subset)
   │  → renderiza tabela no PDF
   │
   └─ $pdf->addKpiSection(['Média' => '45ms', 'Max' => '234ms'])
      → renderiza box de KPIs

6. $pdf->save('/tmp/advanced_report_10084_1704672000.pdf')
   → arquivo binário criado

7. Response enviada:
   Content-Type: application/pdf
   Content-Disposition: attachment; filename="..."
   [arquivo PDF em bytes]
```

## Segurança

### Acesso ao Banco
- **PDO com prepared statements**: Previne SQL injection
- **Credenciais**: Lidas de `zabbix_server.conf` (arquivo sistema)
- **Permissões**: Usa usuário Zabbix (mesmas permissões que server)

### Acesso à API Zabbix
- **Usa API nativa**: Respeita permissões de usuário logado
- **SID validation**: Validação de sessão automática
- **Host filtering**: Apenas hosts que usuário tem permissão

### Geração de PDF
- **Arquivo temporário**: `/tmp/advanced_report_*.pdf`
- **Acesso**: Enviado ao usuário autenticado
- **Limpeza**: Arquivo deletado após download

## Performance

### Otimizações

1. **Limite de histórico**: 10.000 pontos (evita travamento)
2. **Limite de hosts**: 100 por página
3. **Cache opcional**: ConfigManager pode ser cacheado
4. **Índices BD**: Zabbix já tem índices em history, hostid
5. **Timeout**: Recomendado 120s para relatórios grandes

### Queries Importantes

```sql
-- Mais rápida (com índices)
SELECT clock, value FROM history 
WHERE itemid = ? AND clock BETWEEN ? AND ? 
LIMIT 10000;

-- Trends (agregado, muito mais rápido)
SELECT clock, value_avg FROM trends 
WHERE itemid = ? AND clock BETWEEN ? AND ? 
LIMIT 1000;

-- Events com joins
SELECT e.* FROM events e 
JOIN triggers t ON e.objectid = t.triggerid 
WHERE t.hostid = ? AND e.clock BETWEEN ? AND ? 
LIMIT 500;
```

## Extensibilidade

### Como adicionar novo tipo de report

1. **Criar nova action**:
```php
class CustomReportView extends CAction { ... }
```

2. **Adicionar em manifest.json**:
```json
"custom_report": {
  "class": "\\AdvancedReports\\Actions\\CustomReportView"
}
```

3. **Criar view**:
```php
// views/custom_report.view.php
```

4. **Reutilizar gerenciadores**:
```php
$db = new DatabaseManager(...);
$processor = new ReportProcessor($db);
```

## Diagramas Arquiteturais

```
┌──────────────────────────────────────────┐
│         ZABBIX FRONTEND (PHP)            │
├──────────────────────────────────────────┤
│         Zabbix Module API                │
│  (CAction, CView, CModule, API::*)       │
├──────────────────────────────────────────┤
│      ADVANCED REPORTS MODULE             │
│  ┌──────────────────────────────────┐   │
│  │ Actions/ (Controllers)           │   │
│  │ - AdvancedReportsView            │   │
│  │ - AdvancedReportsCreate          │   │
│  │ - AdvancedReportsDownload        │   │
│  └──────────────────────────────────┘   │
│  ┌──────────────────────────────────┐   │
│  │ Includes/ (Business Logic)       │   │
│  │ - DatabaseManager                │   │
│  │ - ConfigManager                  │   │
│  │ - ReportProcessor                │   │
│  │ - PdfGenerator                   │   │
│  └──────────────────────────────────┘   │
│  ┌──────────────────────────────────┐   │
│  │ Views/ (Presentation)            │   │
│  │ - advanced_reports.view.php      │   │
│  │ - advanced_reports.create.php    │   │
│  └──────────────────────────────────┘   │
├──────────────────────────────────────────┤
│  ZABBIX DATABASE (PostgreSQL/MySQL)      │
│  - hosts, items, history, trends, events │
└──────────────────────────────────────────┘
```

## Próximas Extensões

- [ ] Exportar para Excel (.xlsx)
- [ ] Agendamento automático
- [ ] Email de distribuição
- [ ] Dashboard customizável
- [ ] Cache de PDFs gerados
- [ ] Integration com webhooks
- [ ] Gráficos interativos

---

**Nota**: Esta documentação reflete a versão 1.0.0. Consulte o código-fonte para detalhes atualizados.
