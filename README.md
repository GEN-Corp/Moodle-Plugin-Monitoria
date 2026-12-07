# Monitoria Online — Plugin Master para Moodle (`local_monitoria`)

Plugin oficial da **GEN Corp** desenvolvido para a disciplina **Projeto de Software (IFSP Campus Capivari — Prof. Caio)**, convertendo os requisitos do Jira (`SCRUM-56` a `SCRUM-91`) em uma extensão nativa do Moodle **sem alterar o tema ou o core do Moodle**.

## O que este Plugin Master inclui

1. **Integração Nativa na Barra do Curso (`Curso | Participantes | Notas | Competências | Monitoria`)**
   - Adicionado via `local_monitoria_extend_navigation_course()` sem modificar nenhum arquivo do Moodle padrão.
2. **Controle de Acesso por Perfil (RBAC)**
   - **Professor / Coordenador:** Acesso total; vincula e gerencia Monitores na disciplina, cria/encerra horários, acompanha chamadas e responde dúvidas escaladas pelos monitores.
   - **Monitor:** Visualiza disciplinas em que atua como monitor, cadastra horários (Presencial / Google Meet / Híbrido), registra **Presença / Falta** dos alunos agendados, responde dúvidas (incluindo **anônimas**) e pode **Escalar para o Professor**.
   - **Estudante:** Acessa exclusivamente a área de Monitoria para consultar horários em tempo real, agendar/cancelar vagas, entrar no Google Meet, acompanhar seu histórico de presença e enviar dúvidas (normais ou **anônimas**).
3. **Segurança e Sincronização Firebase**
   - Configurável em *Administração do Site > Plugins > Plugins locais > Monitoria Online (GEN Corp)*.
   - Opera 100% no banco nativo do Moodle por padrão e ativa verificação HMAC-SHA256 + sincronização em tempo real com Firebase Realtime Database quando configurado.

## Instalação no Moodle Padrão

1. Copie a pasta `local/monitoria` para `<moodle-root>/local/monitoria`.
2. Acesse o Moodle como Administrador (ou execute `php admin/cli/upgrade.php --non-interactive`).
3. Entre em qualquer disciplina e clique na aba **Monitoria** ao lado de *Competências*.

---
*Desenvolvido com excelência por NextCodeGen </>*
