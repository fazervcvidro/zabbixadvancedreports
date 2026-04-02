# Changelog - Advanced Reports

Todas as mudanças notáveis neste projeto serão documentadas aqui.

## [1.0.0] - 2024-01-XX

### Adicionado
- ✅ Módulo Zabbix funcional para geração de relatórios PDF
- ✅ Interface web integrada no frontend Zabbix
- ✅ Acesso direto ao banco de dados Zabbix (sem API HTTP)
- ✅ Leitura automática de `zabbix_server.conf`
- ✅ Suporte a PostgreSQL e MySQL
- ✅ Dashboard de seleção de hosts
- ✅ Geração de relatórios com período customizável (máx. 90 dias)
- ✅ Cálculo de KPIs (disponibilidade, latência, percentis)
- ✅ Exportação em PDF
- ✅ Interface responsiva com CSS moderno
- ✅ JavaScript para validação de formulário
- ✅ Documentação completa (README, ARCHITECTURE)

### Classes Implementadas
- `DatabaseManager` - Acesso ao banco Zabbix
- `ConfigManager` - Parse de zabbix_server.conf
- `ReportProcessor` - Cálculos e processamento dados
- `PdfGenerator` - Geração de PDFs
- `Module` - Inicialização module
- `AdvancedReportsView` - Ação principal
- `AdvancedReportsCreate` - Geração de relatório
- `AdvancedReportsDownload` - Download PDF

### Assets
- `advanced_reports.css` - Estilos da interface
- `advanced_reports.js` - Funcionalidades cliente

### Documentação
- `README.md` - Guia de instalação e uso
- `ARCHITECTURE.md` - Detalhes técnicos

## [Planejado] v1.1.0

### Futuro
- [ ] Exportação em Excel (.xlsx)
- [ ] Suporte a gráficos (incluir Chart.js)
- [ ] Agendamento automático de relatórios
- [ ] Envio por email
- [ ] Cache de PDFs gerados (para relatórios repetidos)
- [ ] Widget para dashboard Zabbix
- [ ] API REST adicional (se desejar)
- [ ] Múltiplas templates de relatório
- [ ] Tradução para português (i18n)

## [Planejado] v2.0.0

### Futuro
- [ ] Painel de administração
- [ ] Customização completa de templates
- [ ] Sistema de permissões granulares
- [ ] Histórico de versões de relatórios
- [ ] Comparação período-a-período
- [ ] Integração com terceiros (Slack, Teams)
- [ ] Banco de dados separado para cache
- [ ] Interface de mobile otimizada

---

**Nota**: Este projeto segue [Semantic Versioning](https://semver.org/):
- **MAJOR**: Mudanças incompatíveis
- **MINOR**: Novas funcionalidades compatíveis
- **PATCH**: Correcções de bugs
