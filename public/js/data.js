/* Taimoor Lace — Product Data */

const CATEGORIES = window.TAIMOOR_CATEGORIES ?? ['Guipure', 'Chantilly', 'Embroidery', 'Cord', 'Border'];

const CATALOG = window.TAIMOOR_CATALOG ?? [
  {
    id: 'main-guipure',
    name: 'Guipure Floral Lace',
    category: 'Guipure',
    color: '#F5F0E8',
    variations: [
      {
        id: 'v-gf-white', label: 'White', color: '#F5F0E8',
        items: [
          { id: 'sku-001a', sku: 'GL-WF-12', width: '12 cm', pattern: 'WF-2024', price: 780, stock: 56 },
          { id: 'sku-001', sku: 'GL-WF-15', width: '15 cm', pattern: 'WF-2024', price: 850, stock: 124.5 },
        ],
      },
      {
        id: 'v-gf-navy', label: 'Navy', color: '#1E3A5F',
        items: [{ id: 'sku-006', sku: 'GL-NW-15', width: '15 cm', pattern: 'NW-2024', price: 890, stock: 32 }],
      },
      {
        id: 'v-gf-red', label: 'Red', color: '#B91C1C',
        items: [{ id: 'sku-011', sku: 'GL-RC-15', width: '15 cm', pattern: 'RC-2024', price: 870, stock: 18.7 }],
      },
    ],
  },
  {
    id: 'main-chantilly',
    name: 'Chantilly Rose Lace',
    category: 'Chantilly',
    color: '#FECDD3',
    variations: [
      {
        id: 'v-cr-black', label: 'Black', color: '#1C1917',
        items: [{ id: 'sku-002', sku: 'CH-BR-12', width: '12 cm', pattern: 'BR-2024', price: 1200, stock: 45.2 }],
      },
      {
        id: 'v-cr-blush', label: 'Blush', color: '#FECDD3',
        items: [{ id: 'sku-007', sku: 'CH-BP-12', width: '12 cm', pattern: 'BP-2024', price: 1150, stock: 5.2 }],
      },
      {
        id: 'v-cr-lav', label: 'Lavender', color: '#C4B5FD',
        items: [{ id: 'sku-012', sku: 'CH-LV-12', width: '12 cm', pattern: 'LV-2024', price: 1180, stock: 22.4 }],
      },
    ],
  },
  {
    id: 'main-embroidery',
    name: 'Embroidery Scroll Lace',
    category: 'Embroidery',
    color: '#FEF3C7',
    variations: [
      {
        id: 'v-es-ivory', label: 'Ivory', color: '#FEF3C7',
        items: [{ id: 'sku-003', sku: 'EM-IS-20', width: '20 cm', pattern: 'IS-2024', price: 950, stock: 8.5 }],
      },
      {
        id: 'v-es-sage', label: 'Sage', color: '#86EFAC',
        items: [{ id: 'sku-008', sku: 'EM-SL-18', width: '18 cm', pattern: 'SL-2024', price: 920, stock: 56.3 }],
      },
    ],
  },
  {
    id: 'main-cord',
    name: 'Cord Lace',
    category: 'Cord',
    color: '#FFFBEB',
    variations: [
      {
        id: 'v-cl-burg', label: 'Burgundy', color: '#7C2D12',
        items: [{ id: 'sku-004', sku: 'CD-BG-10', width: '10 cm', pattern: 'BG-2024', price: 650, stock: 210 }],
      },
      {
        id: 'v-cl-cream', label: 'Cream', color: '#FFFBEB',
        items: [{ id: 'sku-009', sku: 'CD-CR-10', width: '10 cm', pattern: 'CR-2024', price: 620, stock: 145 }],
      },
    ],
  },
  {
    id: 'main-border',
    name: 'Border Trim Lace',
    category: 'Border',
    color: '#CA8A04',
    variations: [
      {
        id: 'v-bt-gold', label: 'Gold', color: '#CA8A04',
        items: [{ id: 'sku-005', sku: 'BD-GT-08', width: '8 cm', pattern: 'GT-2024', price: 480, stock: 67.8 }],
      },
      {
        id: 'v-bt-silver', label: 'Silver', color: '#D4D4D8',
        items: [{ id: 'sku-010', sku: 'BD-SE-06', width: '6 cm', pattern: 'SE-2024', price: 420, stock: 89.5 }],
      },
    ],
  },
];

function flattenCatalog(catalog) {
  const skus = [];
  catalog.forEach(main => {
    main.variations.forEach(v => {
      v.items.forEach(item => {
        skus.push({
          ...item,
          mainId: main.id,
          mainName: main.name,
          category: main.category,
          variationId: v.id,
          colorName: v.label,
          color: v.color,
          name: `${main.name} — ${v.label}`,
          path: `${main.name} › ${v.label} › ${item.width}`,
        });
      });
    });
  });
  return skus;
}

let allSkus = flattenCatalog(CATALOG);

function rebuildSkus() {
  allSkus = flattenCatalog(CATALOG);
}

function getMain(id) { return CATALOG.find(m => m.id === id); }
function getVariation(mainId, varId) { return getMain(mainId)?.variations.find(v => v.id === varId); }
function getSku(id) { return allSkus.find(s => s.id === id); }
