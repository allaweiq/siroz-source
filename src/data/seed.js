export const projects = [
  {
    id: 'siroz-main',
    name: 'سي روز',
    description: 'جلسات ليزر وعناية بالبشرة',
    initials: 'س',
    status: 'نشط',
  },
  {
    id: 'siroz-spa',
    name: 'سي روز سبا',
    description: 'علاج طبيعي وتأهيل',
    initials: 'س',
    status: 'نشط',
  },
];

export const users = [
  { username: 'beauty', password: '1234', fullName: 'أحمد المدير' },
];

export const appUsers = [
  {
    id: 'admin-1',
    name: 'أحمد المدير',
    username: '@admin',
    password: '123456',
    role: 'مدير',
    allowedPages: ['وصول كامل لجميع الصفحات'],
  },
  {
    id: 'rec-1',
    name: 'سارة الاستقبال',
    username: '@sara',
    password: 'sara123',
    role: 'استقبال',
    allowedPages: ['لوحة التحكم', 'العملاء', 'الفواتير', 'الجلسات', 'بوابة العملاء', 'الخدمات', 'الكوبونات', 'التقارير'],
  },
  {
    id: 'sales-1',
    name: 'محمد المبيعات',
    username: '@mohamed',
    password: 'mohamed123',
    role: 'مبيعات',
    allowedPages: ['لوحة التحكم', 'العملاء', 'الفواتير', 'الخدمات', 'الكوبونات', 'الجلسات', 'التقارير', 'بوابة العملاء'],
  },
];

export const dashboardStats = {
  clients: 2,
  active: 2,
  sessionsLeft: 9,
  revenue: '١٬١٩٠٬٠٠٠ د.ع',
};

export const initialData = {
  clients: [
    {
      id: 'c1',
      code: 'ع',
      name: 'عميل اختبار اوفلاين',
      phone: '07770000001',
      status: 'نشط',
      serviceType: 'علاج حب الشباب',
      totalSessions: 6,
      usedSessions: 0,
      price: 160000,
      birthdate: '١ كانون الثاني ١٩٩٠',
      createdAt: '٩ تموز ٢٠٢٦',
    },
    {
      id: 'c2',
      code: 'م',
      name: 'منى الزهراني',
      phone: '0561234567',
      status: 'نشط',
      serviceType: 'جلسات ليزر',
      totalSessions: 8,
      usedSessions: 5,
      price: 280000,
      birthdate: '٢٠ آب ١٩٨٨',
      createdAt: '٢٢ آذار ٢٠٢٤',
    },
  ],
  invoices: [
    { id: 'i1', number: 'INV-2024-001', client: '—', drCode: '—', service: 'جلسات ليزر', sessions: 8, amount: 250000, usd: 190.84, rate: 1310, date: '١٥ كانون الثاني ٢٠٢٤' },
    { id: 'i2', number: 'INV-2024-002', client: '—', drCode: '—', service: 'تنظيف بشرة', sessions: 6, amount: 180000, usd: 137.4, rate: 1310, date: '١ شباط ٢٠٢٤' },
    { id: 'i3', number: 'INV-2024-003', client: '—', drCode: '—', service: 'علاج حب الشباب', sessions: 10, amount: 320000, usd: 242.42, rate: 1320, date: '١٠ آذار ٢٠٢٤' },
    { id: 'i4', number: 'INV-2024-004', client: 'منى الزهراني', drCode: 'M4N8', service: 'جلسات ليزر', sessions: 8, amount: 280000, usd: 211.32, rate: 1325, date: '٢٢ آذار ٢٠٢٤' },
    { id: 'i5', number: 'INV-2026-005', client: 'عميل اختبار اوفلاين', drCode: 'ASX3', service: 'علاج حب الشباب', sessions: 6, amount: 160000, usd: 122.14, rate: 1310, date: '٩ تموز ٢٠٢٦' },
  ],
  sessions: [
    { id: 's1', client: '', date: '٢٠ كانون الثاني ٢٠٢٤', status: 'مكتملة', note: 'الجلسة الأولى، نتائج ممتازة', employee: 'سارة الاستقبال' },
    { id: 's2', client: '', date: '٥ شباط ٢٠٢٤', status: 'مكتملة', note: 'تحسن واضح', employee: 'سارة الاستقبال' },
    { id: 's3', client: '', date: '٢٠ شباط ٢٠٢٤', status: 'مكتملة', note: 'الجلسة الثالثة', employee: 'محمد المبيعات' },
    { id: 's4', client: '', date: '١٥ آذار ٢٠٢٤', status: 'مكتملة', note: 'بداية رائعة', employee: 'سارة الاستقبال' },
    { id: 's5', client: '', date: '١ نيسان ٢٠٢٤', status: 'مكتملة', note: 'تحسن ملحوظ', employee: 'سارة الاستقبال' },
    { id: 's6', client: '', date: '١٠ آب ٢٠٢٥', status: 'مجدولة', note: 'موعد الجلسة الرابعة', employee: 'سارة الاستقبال', late: true },
    { id: 's7', client: '', date: '١٥ آب ٢٠٢٥', status: 'مجدولة', note: 'موعد الجلسة القادمة', employee: 'سارة الاستقبال', late: true },
    { id: 's8', client: '', date: '٢٥ آب ٢٠٢٥', status: 'مجدولة', note: 'موعد الجلسة الخامسة', employee: 'سارة الاستقبال', late: true },
  ],
  services: [
    { id: 'sv1', name: 'ليزر وجه', description: 'إزالة شعر الوجه بالليزر', sessions: 6, price: 180000, periodDays: 20, active: true },
    { id: 'sv2', name: 'ليزر إبط', description: 'إزالة شعر الإبط بالليزر', sessions: 6, price: 120000, periodDays: 20, active: true },
    { id: 'sv3', name: 'ليزر بكيني', description: 'إزالة شعر منطقة البكيني بالليزر', sessions: 8, price: 250000, periodDays: 20, active: true },
    { id: 'sv4', name: 'ليزر ساقين', description: 'إزالة شعر الساقين بالليزر', sessions: 8, price: 300000, periodDays: 20, active: true },
    { id: 'sv5', name: 'تنظيف بشرة', description: 'تنظيف وترطيب البشرة', sessions: 4, price: 120000, periodDays: 30, active: true },
    { id: 'sv6', name: 'علاج حب الشباب', description: 'علاج حب الشباب بالليزر', sessions: 6, price: 160000, periodDays: 14, active: true },
  ],
  coupons: [
    { id: 'cp1', code: 'NORA20', status: 'منتهي', discountText: '20%', expiresAt: '٣١ كانون الأول ٢٠٢٤' },
    { id: 'cp2', code: 'LAMA100', status: 'مستخدم', discountText: '100000 د.ع', expiresAt: '٣١ آب ٢٠٢٤' },
  ],
  ads: [
    {
      id: 'ad1',
      title: 'عرض الصيف 🌞',
      status: 'منتهي',
      audience: 'لجميع العملاء',
      body: 'خصم 15% على جميع جلسات الليزر خلال شهر يوليو. لا تفوّتي الفرصة!',
      createdAt: '١ تموز ٢٠٢٥',
      expiresAt: '٣١ تموز ٢٠٢٥',
      active: true,
    },
    {
      id: 'ad2',
      title: 'مواعيد الإجازة',
      status: 'منتهي',
      audience: 'لجميع العملاء',
      body: 'نُعلمكم أن الدوام سيكون من 10 صباحاً حتى 6 مساءً خلال فترة الإجازة.',
      createdAt: '١ تموز ٢٠٢٥',
      expiresAt: '٣١ آب ٢٠٢٥',
      active: true,
    },
  ],
  doctors: [
    { id: 'd1', name: 'د. علي حسن', drCode: 'ALI1', loginCode: '7412', active: true, canAddSession: true, canAddCoupon: true },
    { id: 'd2', name: 'د. سارة نزار', drCode: 'SAR2', loginCode: '8523', active: true, canAddSession: true, canAddCoupon: true },
  ],
  systemUsers: appUsers,
  report: {
    totalRevenue: 1190000,
    avgInvoice: 238000,
    invoicesCount: 5,
    sessionsCount: 8,
    activeClients: 2,
    completedClients: 0,
    monthlyRevenue: [
      { month: 'يناير', value: 250000 },
      { month: 'فبراير', value: 180000 },
      { month: 'مارس', value: 600000 },
      { month: 'أبريل', value: 160000 },
      { month: 'يوليو', value: 0 },
    ],
    monthlySessions: [
      { month: 'يناير', value: 1 },
      { month: 'فبراير', value: 2 },
      { month: 'مارس', value: 3 },
      { month: 'أبريل', value: 4 },
      { month: 'يوليو', value: 0 },
    ],
    serviceDistribution: [
      { name: 'جلسات ليزر', value: 530000 },
      { name: 'تنظيف بشرة', value: 180000 },
      { name: 'علاج حب الشباب', value: 480000 },
    ],
    usdRate: 1310,
    rateHistory: [
      { rate: 1310, note: 'السعر الافتراضي', date: '١ كانون الثاني ٢٠٢٤', current: true },
    ],
  },
};
