# 🔧 GUIA: Correção da Aceitação Automática de Pedidos

## ❌ PROBLEMA IDENTIFICADO
Os pedidos estão sendo aceitos automaticamente pelo sistema, mas deveriam ser aceitos manualmente pelos restaurantes.

## ✅ SOLUÇÃO
Alterar a configuração `order_confirmation_model` de `deliveryman` para `store`.

---

## 📋 MÉTODO 1: Via Painel Administrativo (RECOMENDADO)

### Passos:
1. **Acesse o painel administrativo**
   - URL: `http://localhost/AdminPainel/admin`
   - Faça login como administrador

2. **Navegue para Configurações de Negócio**
   - Menu: `Business Settings` → `Business Setup`
   - Ou acesse diretamente: `http://localhost/AdminPainel/admin/business-settings/business-setup`

3. **Localize a seção "Who Will Confirm Order?"**
   - Procure pela pergunta: "Quem irá confirmar o pedido?"
   - Você verá duas opções:
     - ⚪ **Store** (Restaurante)
     - 🔘 **Deliveryman** (Entregador) ← *Atualmente selecionado*

4. **Altere para "Store"**
   - Selecione a opção **"Store"**
   - Clique em **"Submit"** ou **"Salvar"**

5. **Confirme a alteração**
   - Verifique se a opção "Store" está selecionada
   - A configuração foi aplicada!

---

## 🗄️ MÉTODO 2: Via Banco de Dados (ALTERNATIVO)

### Pré-requisitos:
- XAMPP/MySQL rodando
- Acesso ao phpMyAdmin ou cliente MySQL

### Passos:

#### A) Iniciar MySQL:
1. Abra o XAMPP Control Panel
2. Clique em "Start" ao lado de "MySQL"
3. Aguarde até ficar verde

#### B) Executar script SQL:
1. Acesse phpMyAdmin: `http://localhost/phpmyadmin`
2. Selecione o banco `movy_local`
3. Vá na aba "SQL"
4. Execute este comando:

```sql
-- Verificar configuração atual
SELECT `key`, `value` FROM business_settings WHERE `key` = 'order_confirmation_model';

-- Alterar para 'store'
UPDATE business_settings 
SET `value` = 'store', updated_at = NOW() 
WHERE `key` = 'order_confirmation_model';

-- Verificar se foi alterado
SELECT `key`, `value` FROM business_settings WHERE `key` = 'order_confirmation_model';
```

#### C) Ou executar o script PHP:
1. Certifique-se que o MySQL está rodando
2. Execute no terminal:
```bash
C:\xampp\php\php.exe fix_order_confirmation.php
```

---

## 🧪 COMO TESTAR A CORREÇÃO

### 1. Fazer um novo pedido:
- Abra o app Flutter
- Faça login como cliente
- Adicione itens ao carrinho
- Finalize o pedido com pagamento

### 2. Verificar comportamento:
- ❌ **ANTES**: Pedido era aceito automaticamente
- ✅ **DEPOIS**: Pedido fica pendente, aguardando aceitação do restaurante

### 3. Aceitar pelo restaurante:
- Acesse o painel do restaurante
- Veja o pedido na lista de "Novos Pedidos"
- Clique em "Aceitar" manualmente

---

## 📊 CONFIGURAÇÕES RELACIONADAS

| Configuração | Valor Atual | Valor Correto | Descrição |
|--------------|-------------|---------------|------------|
| `order_confirmation_model` | `deliveryman` | `store` | Quem confirma o pedido |
| `guest_checkout_status` | `1` | `1` | Checkout sem login |

---

## 🔍 VERIFICAÇÃO FINAL

Após aplicar a correção, verifique:

✅ **Configuração alterada**: `order_confirmation_model = 'store'`  
✅ **Pedidos não são mais aceitos automaticamente**  
✅ **Restaurantes precisam aceitar manualmente**  
✅ **App funciona normalmente**  

---

## 📞 SUPORTE

Se houver problemas:
1. Verifique se o MySQL está rodando
2. Confirme que está logado como admin
3. Teste com um pedido real
4. Verifique os logs do sistema

**Arquivos criados para suporte:**
- `fix_order_confirmation.php` - Script automático
- `fix_order_confirmation.sql` - Comandos SQL manuais
- `GUIA_CORRECAO_PEDIDOS.md` - Este guia

---

## ✨ RESULTADO ESPERADO

**ANTES DA CORREÇÃO:**
```
Cliente faz pedido → Sistema aceita automaticamente → Restaurante recebe pedido já aceito
```

**DEPOIS DA CORREÇÃO:**
```
Cliente faz pedido → Pedido fica pendente → Restaurante precisa aceitar manualmente
```

🎯 **Objetivo alcançado**: Restaurantes agora controlam a aceitação dos pedidos!