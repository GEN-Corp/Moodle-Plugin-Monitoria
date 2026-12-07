# 🎓 Monitoria Online — Plugin Master para Moodle (`local_monitoria`)

> **Extensão oficial de servidor para Moodle 4.x sem alterações no core ou no layout institucional**  
> **Instituto Federal de Educação, Ciência e Tecnologia de São Paulo (IFSP) — Campus Capivari**  
> **Disciplina:** Projeto de Software (`CPVPRJS`) • **Orientador:** Prof. Caio Hamamura • **Equipe:** GEN Corp  

[![Moodle](https://img.shields.io/badge/Moodle-4.1%20%E2%80%93%204.5%20LTS-f98012?style=for-the-badge&logo=moodle&logoColor=white)](https://github.com/GEN-Corp/Moodle-Plugin-Monitoria/releases/tag/v1.0.0-mvp)
[![Firebase](https://img.shields.io/badge/Firebase-Realtime%20Sync-ffca28?style=for-the-badge&logo=firebase&logoColor=black)](https://firebase.google.com/)
[![Release](https://img.shields.io/badge/Download-v1.0.0--mvp%20(.zip)-0f6cbf?style=for-the-badge)](https://github.com/GEN-Corp/Moodle-Plugin-Monitoria/releases/latest)

---

## 💡 Visão Geral do Projeto

O **`local_monitoria`** é um **Plugin Master** instalável em qualquer instância padrão do Moodle 4.x. Ele adiciona uma nova aba **Monitoria** diretamente na barra secundária da disciplina (`Curso | Participantes | Notas | Competências | Monitoria`) utilizando exclusivamente os hooks nativos do Moodle (`local_monitoria_extend_navigation_course`), preservando 100% da identidade visual e do código-fonte original da plataforma.

> 🔗 **Também disponível como Extensão de Navegador (para uso imediato sem permissão de Admin no servidor):**  
> [GEN-Corp/Moodle-Extensao-Monitoria](https://github.com/GEN-Corp/Moodle-Extensao-Monitoria)

---

## 🏗️ Arquitetura e Integração

```mermaid
flowchart LR
    U["Usuário Moodle (Aluno / Monitor / Professor)"] -->|"Aba nativa Monitoria"| P["Plugin local_monitoria (PHP + XMLDB)"]
    P -->|"Sessão + CSRF + Capabilities"| DB[("Banco Nativo Moodle (MariaDB / PostgreSQL)")]
    P -->|"Token HMAC-SHA256 + Eventos"| FB[("Firebase Realtime Database")]
    P -->|"Links de Sala Remota"| GM["Google Meet"]
```

---

## 🔐 Matriz de Perfis e Permissões (RBAC)

| Funcionalidade | Estudante | Monitor | Professor |
| :--- | :---: | :---: | :---: |
| Acessar aba **Monitoria** na disciplina | ✅ | ✅ | ✅ |
| Consultar horários e vagas em tempo real | ✅ | ✅ | ✅ |
| Agendar / cancelar vaga e entrar no **Google Meet** | ✅ | ✅ | ✅ |
| Enviar dúvidas (normais ou **anônimas**) | ✅ | ✅ | ✅ |
| Responder dúvidas no fórum | ❌ | ✅ | ✅ |
| **Escalar dúvida complexa** para o Professor | ❌ | ✅ | ❌ |
| Criar/encerrar horários de monitoria | ❌ | ✅ | ✅ |
| Registrar **Chamada (Presente / Falta)** | ❌ | ✅ | ✅ |
| Publicar itens de **FAQ & Avisos** | ❌ | ✅ | ✅ |
| **Designar, ativar ou desativar Monitores** | ❌ | ❌ | ✅ |

---

## 📦 Como Instalar no Moodle Oficial

### Opção 1 — Upload direto pelo Painel (Recomendado)
1. Baixe o pacote **`local_monitoria.zip`** na aba [**Releases (v1.0.0-mvp)**](https://github.com/GEN-Corp/Moodle-Plugin-Monitoria/releases/latest).
2. No Moodle, acesse como Administrador:  
   **Administração do site > Plugins > Instalar plugins**.
3. Envie o arquivo `local_monitoria.zip` e clique em **Instalar plugin a partir do arquivo ZIP**.
4. Confirme a atualização do banco de dados (6 tabelas relacionais criadas automaticamente via `db/install.xml`).

### Opção 2 — Instalação Manual / CLI
```bash
# Copie a pasta local/monitoria para a raiz do seu Moodle
cp -r local/monitoria /caminho/do/moodle/local/monitoria

# Execute a atualização via CLI do Moodle
php /caminho/do/moodle/admin/cli/upgrade.php --non-interactive
```

---

## 🔥 Configuração do Firebase (Segurança & Tempo Real)

O plugin funciona **100% offline/local** no banco do Moodle por padrão e ativa a sincronização em tempo real quando conectado ao Firebase:

1. Acesse **Administração do site > Plugins > Plugins locais > Monitoria Online (GEN Corp)**.
2. Ative **Integração Firebase** e **Exigir Token de Verificação Firebase**.
3. Preencha os dados do seu projeto Firebase (`Project ID`, `Web API Key`, `Auth Domain` e `Realtime Database URL`).

---

## 🧩 Estrutura do Plugin Master

```text
local/monitoria/
├── version.php                  # Metadados do plugin (Moodle 4.1 - 4.5 LTS)
├── lib.php                      # Hook na barra secundária do curso (ao lado de Competências)
├── index.php                    # Controlador principal com proteção CSRF, RBAC e abas nativas
├── settings.php                 # Painel administrativo (Firebase + Google Meet)
├── styles.css                   # Estilização responsiva compatível com o tema Boost
├── classes/
│   ├── manager.php              # Regras de negócio (monitores, slots, presença, tickets, FAQ)
│   ├── firebase_bridge.php      # Verificação HMAC-SHA256 e sync REST com Firebase RTDB
│   └── privacy/provider.php     # Conformidade com Privacy API do Moodle
├── db/
│   ├── install.xml              # 6 tabelas relacionais (monitors, slots, bookings, tickets, msgs, faq)
│   ├── access.php               # Capabilities por perfil
│   └── messages.php             # Provedores de notificação nativa do Moodle
├── lang/
│   ├── pt_br/local_monitoria.php
│   └── en/local_monitoria.php
└── tests/
    └── manager_test.php         # Testes automatizados (PHPUnit)
```

---

## 📋 Rastreabilidade com o Jira (`SCRUM`)

- **Épico 1 (`SCRUM-56`):** Autenticação, Perfis e Acessos Acadêmicos (`SCRUM-61`–`64`)
- **Épico 2 (`SCRUM-57`):** Gestão de Disciplinas e Monitores (`SCRUM-46`, `SCRUM-47`, `SCRUM-65`–`68`)
- **Épico 3 (`SCRUM-58`):** Agendamento, Google Meet e Salas Híbridas (`SCRUM-35`, `SCRUM-69`–`72`, `SCRUM-89`)
- **Épico 4 (`SCRUM-59`):** Central de Dúvidas, Anonimato, Escalonamento e FAQ (`SCRUM-37`, `SCRUM-38`, `SCRUM-77`–`80`)
- **Épico 5 (`SCRUM-60`):** Dashboards, Notificações e Firebase (`SCRUM-33`, `SCRUM-55`, `SCRUM-73`–`76`, `SCRUM-90`, `SCRUM-91`)

---

## 👥 Equipe GEN Corp

- **Eduardo Gritti Medeiros Teixeira**
- **Gabriel Rodrigues da Rocha Forti**
- **Nicolas de Azevedo Andrade Santana**

*Desenvolvido com excelência por **NextCodeGen </>**.*
