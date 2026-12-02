document.addEventListener('DOMContentLoaded', () => {
  const search = document.getElementById('tableSearch');
  if (search) search.addEventListener('input', () => {
    const term = search.value.toLocaleLowerCase('pt-BR');
    document.querySelectorAll('.filter-table tbody tr').forEach(row => {
      row.style.display = row.innerText.toLocaleLowerCase('pt-BR').includes(term) ? '' : 'none';
    });
  });
});

// Cadastro de venda com vários produtos e prévia dos totais.
document.addEventListener('DOMContentLoaded', () => {
  const container = document.getElementById('saleItems');
  if (!container) return;
  const addButton = document.getElementById('addSaleItem');
  const totalOutput = document.getElementById('saleTotal');
  const profitOutput = document.getElementById('saleProfit');
  const products = window.saleProductOptions || [];
  let nextIndex = 1;
  const currency = value => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value || 0);

  function updatePreview() {
    let total = 0, profit = 0;
    container.querySelectorAll('.sale-item-row').forEach(row => {
      const option = row.querySelector('.sale-product-select')?.selectedOptions[0];
      if (!option || !option.value) return;
      const qty = Math.max(0, Number(row.querySelector('.sale-qty').value) || 0);
      const price = Math.max(0, Number(row.querySelector('.sale-price').value) || 0);
      const discount = Math.max(0, Number(row.querySelector('.sale-discount').value) || 0);
      const lineTotal = Math.max(0, qty * price - discount);
      total += lineTotal;
      profit += lineTotal * (Number(option.dataset.margin) || 0) / 100;
      const meta = row.querySelector('.sale-item-meta');
      if (meta) meta.textContent = `${option.dataset.brand || ''} · margem de lucro ${Number(option.dataset.margin || 0).toLocaleString('pt-BR')}%`;
    });
    totalOutput.textContent = currency(total);
    profitOutput.textContent = currency(profit);
  }

  function bindRow(row) {
    const select = row.querySelector('.sale-product-select');
    select.addEventListener('change', () => {
      const option = select.selectedOptions[0];
      if (option && option.value) row.querySelector('.sale-price').value = Number(option.dataset.price || 0).toFixed(2);
      updatePreview();
    });
    row.querySelectorAll('input').forEach(input => input.addEventListener('input', updatePreview));
    row.querySelector('.remove-sale-item').addEventListener('click', () => {
      const rows = container.querySelectorAll('.sale-item-row');
      if (rows.length === 1) {
        row.querySelector('select').value = '';
        row.querySelector('.sale-qty').value = 1;
        row.querySelector('.sale-price').value = '0.00';
        row.querySelector('.sale-discount').value = '0.00';
      } else row.remove();
      updatePreview();
    });
  }

  function makeRow(index) {
    const row = document.createElement('div');
    row.className = 'sale-item-row';
    const options = ['<option value="">Selecione um produto</option>', ...products.map(p => `<option value="${p.id}" data-price="${p.price}" data-margin="${p.margin}" data-brand="${String(p.brand).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))}">${String(p.label).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))}</option>`)].join('');
    row.innerHTML = `<label class="sale-product">Produto<select name="itens[${index}][produto_id]" class="sale-product-select" required>${options}</select></label><label>Qtd.<input type="number" name="itens[${index}][quantidade]" class="sale-qty" min="1" step="1" value="1" required></label><label>Preço unit. (R$)<input type="number" name="itens[${index}][valor_unitario]" class="sale-price" min="0" step="0.01" value="0.00" required></label><label>Desconto (R$)<input type="number" name="itens[${index}][desconto]" class="sale-discount" min="0" step="0.01" value="0.00" required></label><button type="button" class="remove-sale-item" aria-label="Remover produto" title="Remover produto">×</button><small class="sale-item-meta">Selecione o produto para carregar preço e margem da marca.</small>`;
    return row;
  }

  bindRow(container.querySelector('.sale-item-row'));
  addButton?.addEventListener('click', () => {
    const row = makeRow(nextIndex++);
    container.appendChild(row);
    bindRow(row);
  });
  updatePreview();
});

// Abas do painel (ex.: "Resumo e gráfico" / "Produtos vendidos") e busca na tabela de detalhes.
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-tabs]').forEach(box => {
    const buttons = box.querySelectorAll('.tab-btn');
    const panes = box.querySelectorAll('.tab-pane');
    buttons.forEach(btn => btn.addEventListener('click', () => {
      buttons.forEach(b => b.classList.toggle('active', b === btn));
      panes.forEach(p => { const on = p.dataset.pane === btn.dataset.tab; p.classList.toggle('active', on); p.hidden = !on; });
    }));
  });
  document.querySelectorAll('input[data-filter]').forEach(input => {
    input.addEventListener('input', () => {
      const term = input.value.toLocaleLowerCase('pt-BR');
      document.querySelectorAll(input.dataset.filter + ' tbody tr').forEach(row => {
        row.style.display = row.innerText.toLocaleLowerCase('pt-BR').includes(term) ? '' : 'none';
      });
    });
  });
});
