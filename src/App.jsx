import { useMemo, useState } from 'react';
import ConnectionBadge from './components/ConnectionBadge';
import { initialData, projects, users } from './data/seed';
import './App.css';

const STORAGE_KEYS = {
  projectId: 'projectId',
  username: 'src_signed_user',
  currency: 'cms_currency',
  headerMode: 'cms_header_layout_mode',
  clients: 'cms_clients',
  invoices: 'cms_invoices',
  sessions: 'cms_sessions',
  services: 'cms_services',
  coupons: 'cms_coupons',
  ads: 'cms_announcements',
  doctors: 'cms_doctors',
  systemUsers: 'cms_users',
};

const TABS = [
  'الرئيسية',
  'العملاء',
  'الفواتير',
  'الجلسات',
  'الخدمات',
  'الكوبونات',
  'الإعلانات',
  'التقارير',
  'بوابة العملاء',
  'الإعدادات',
  'الأطباء',
  'المستخدمون',
];

function todayAr() {
  return new Date().toLocaleString('ar-IQ', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function iqd(amount) {
  return `${Number(amount || 0).toLocaleString('ar-IQ')} د.ع`;
}

function usd(amount) {
  return `$ ${Number(amount || 0).toFixed(2)}`;
}

function readArray(key, fallback, minLength = 1) {
  try {
    const raw = localStorage.getItem(key);
    if (!raw) return fallback;
    const parsed = JSON.parse(raw);
    if (!Array.isArray(parsed)) return fallback;
    return parsed.length >= minLength ? parsed : fallback;
  } catch {
    return fallback;
  }
}

function ProjectSelect({ onChoose }) {
  return (
    <main className="auth-screen">
      <h1>نظام إدارة العملاء</h1>
      <p>اختر المشروع للدخول</p>
      <div className="project-grid">
        {projects.map((project) => (
          <button key={project.id} className="project-card" onClick={() => onChoose(project.id)}>
            <div className="project-badge">{project.initials}</div>
            <h3>{project.name}</h3>
            <p>{project.description}</p>
          </button>
        ))}
      </div>
    </main>
  );
}

function Login({ projectId, onBack, onLogin }) {
  const [username, setUsername] = useState('beauty');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const project = useMemo(() => projects.find((p) => p.id === projectId), [projectId]);

  function submit(e) {
    e.preventDefault();
    const user = users.find((u) => u.username === username && u.password === password);
    if (!user) {
      setError('بيانات الدخول غير صحيحة');
      return;
    }
    onLogin(user.username);
  }

  return (
    <main className="auth-screen narrow">
      <button className="ghost" onClick={onBack}>العودة للمشاريع</button>
      <h1>{project?.name || 'المشروع'}</h1>
      <p>تسجيل الدخول</p>
      <form className="login-card" onSubmit={submit}>
        <label>اسم المستخدم<input value={username} onChange={(e) => setUsername(e.target.value)} /></label>
        <label>كلمة المرور<input type="password" value={password} onChange={(e) => setPassword(e.target.value)} /></label>
        <button type="submit" className="primary">دخول</button>
        {error ? <p className="error">{error}</p> : null}
      </form>
    </main>
  );
}

function HomeView({ clients, invoices, sessions }) {
  const activeClients = clients.filter((c) => c.status === 'نشط').length;
  const sessionsLeft = clients.reduce((sum, c) => sum + Math.max(0, Number(c.totalSessions || 0) - Number(c.usedSessions || 0)), 0);
  const revenue = invoices.reduce((sum, i) => sum + Number(i.amount || 0), 0);

  const homeSessionOrder = ['موعد الجلسة القادمة', 'تحسن ملحوظ', 'بداية رائعة', 'موعد الجلسة الخامسة', 'موعد الجلسة الرابعة'];
  const recentSessions = homeSessionOrder
    .map((note) => sessions.find((s) => s.note === note))
    .filter(Boolean);

  return (
    <>
      <section className="cards-4">
        <article><strong>{clients.length}</strong><span>إجمالي العملاء</span></article>
        <article><strong>{activeClients}</strong><span>نشطون</span></article>
        <article><strong>{sessionsLeft}</strong><span>جلسات متبقية</span></article>
        <article><strong>{iqd(revenue)}</strong><span>إجمالي الإيرادات</span></article>
      </section>

      <section className="two-panels">
        <article className="panel">
          <h3>آخر الفواتير</h3>
          {invoices.slice(-5).reverse().map((item) => (
            <div className="line" key={item.id}>
              <div>
                <p>{item.client}</p>
                <small>{item.number}</small>
              </div>
              <span>{iqd(item.amount)}</span>
            </div>
          ))}
        </article>

        <article className="panel">
          <h3>آخر الجلسات</h3>
          {recentSessions.map((item) => (
            <div className="line" key={item.id}>
              <div>
                <p>{item.client}</p>
                <small>{item.note}</small>
              </div>
              <span>{item.date}</span>
            </div>
          ))}
        </article>
      </section>
    </>
  );
}

function ClientsView({ clients }) {
  const [filter, setFilter] = useState('الكل');
  const visible = clients.filter((item) => {
    if (filter === 'نشط') return item.status === 'نشط';
    if (filter === 'مكتمل') return item.status === 'مكتمل';
    if (filter === 'متوقف') return item.status === 'متوقف';
    return true;
  });

  return (
    <section className="panel">
      <div className="toolbar">
        <div className="chip-row">
          {['الكل', 'نشط', 'مكتمل', 'متوقف'].map((status) => (
            <button key={status} className={filter === status ? 'chip active' : 'chip'} onClick={() => setFilter(status)}>{status}</button>
          ))}
        </div>
        <button className="primary">إضافة عميل</button>
      </div>

      <div className="table-wrap">
        <table className="legacy-table">
          <thead>
            <tr>
              <th>العميل</th>
              <th>الهاتف</th>
              <th>الخدمة</th>
              <th>الجلسات</th>
              <th>السعر</th>
              <th>الحالة</th>
              <th>عيد الميلاد</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {visible.map((item) => (
              <tr key={item.id}>
                <td>
                  <div className="name-stack">
                    <strong>{item.name}</strong>
                    <small>{item.createdAt}</small>
                  </div>
                </td>
                <td>{item.phone}</td>
                <td>{item.serviceType}</td>
                <td>{item.usedSessions}/{item.totalSessions}</td>
                <td>{iqd(item.price)}</td>
                <td><span className="status-pill">{item.status}</span></td>
                <td>{item.birthdate}</td>
                <td><button className="mini">عرض</button></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  );
}

function InvoicesView({ invoices }) {
  return (
    <section className="panel table-wrap">
      <table className="legacy-table">
        <thead>
          <tr>
            <th>رقم الفاتورة</th>
            <th>العميل</th>
            <th>DR</th>
            <th>الخدمة</th>
            <th>الجلسات</th>
            <th>السعر (د.ع)</th>
            <th>بالدولار</th>
            <th>سعر الصرف</th>
            <th>التاريخ</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          {invoices.map((item) => (
            <tr key={item.id}>
              <td>{item.number}</td>
              <td>{item.client || '—'}</td>
              <td>{item.drCode || '—'}</td>
              <td>{item.service || '—'}</td>
              <td>{item.sessions || '—'}</td>
              <td>{iqd(item.amount)}</td>
              <td>{usd(item.usd)}</td>
              <td>{Number(item.rate || 0).toLocaleString('ar-IQ')}</td>
              <td>{item.date || '—'}</td>
              <td><button className="mini">عرض</button></td>
            </tr>
          ))}
        </tbody>
      </table>
    </section>
  );
}

function ServicesView({ services }) {
  return (
    <section className="panel">
      <div className="toolbar">
        <p>{services.length} خدمة</p>
        <button className="primary">خدمة جديدة</button>
      </div>
      <div className="cards-grid">
        {services.map((item) => (
          <article className="service-card" key={item.id}>
            <h4>{item.name}</h4>
            <p>{item.description}</p>
            <div className="meta">
              <span>{item.sessions} جلسة</span>
              <span>{iqd(item.price)}</span>
              <span>{item.periodDays} يوم فترة</span>
            </div>
            <button className="mini danger">إيقاف الخدمة</button>
          </article>
        ))}
      </div>
    </section>
  );
}

function CouponsView({ coupons }) {
  return (
    <section className="panel">
      <div className="toolbar">
        <span />
        <button className="primary">كوبون جديد</button>
      </div>
      <div className="cards-grid two">
        {coupons.map((item) => (
          <article className="coupon-card" key={item.id}>
            <h4>{item.code}</h4>
            <p>{item.status}</p>
            <strong>{item.discountText || `${item.discount || 0}%`}</strong>
            <small>{item.expiresAt}</small>
          </article>
        ))}
      </div>
    </section>
  );
}

function SessionsView({ sessions }) {
  const [filter, setFilter] = useState('الكل');
  const visible = sessions.filter((item) => {
    if (filter === 'مجدولة') return item.status === 'مجدولة';
    if (filter === 'مكتملة') return item.status === 'مكتملة';
    return true;
  });

  return (
    <section className="panel">
      <label className="field-label">بحث الطبيب بـ DR Code</label>
      <input className="full-input" placeholder="اكتب الكود المطبوع في الفاتورة (4 رموز) لإظهار بيانات العميل والجلسات." />

      <div className="toolbar">
        <div className="chip-row">
          <button className={filter === 'الكل' ? 'chip active' : 'chip'} onClick={() => setFilter('الكل')}>الكل(8)</button>
          <button className={filter === 'مجدولة' ? 'chip active' : 'chip'} onClick={() => setFilter('مجدولة')}>مجدولة(3)</button>
          <button className={filter === 'مكتملة' ? 'chip active' : 'chip'} onClick={() => setFilter('مكتملة')}>مكتملة(5)</button>
        </div>
        <div className="row-actions">
          <button className="mini">حجز موعد</button>
          <button className="primary">تسجيل جلسة</button>
        </div>
      </div>

      <div className="table-wrap">
        <table className="legacy-table">
          <thead>
            <tr>
              <th>العميل</th>
              <th>الموعد</th>
              <th>الحالة</th>
              <th>الملاحظات</th>
              <th>الموظف</th>
            </tr>
          </thead>
          <tbody>
            {visible.map((item) => (
              <tr key={item.id}>
                <td>{item.client || ''}</td>
                <td>{item.date}</td>
                <td>{item.late ? 'متأخرة ' : ''}{item.status}</td>
                <td>{item.note}</td>
                <td>{item.employee}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </section>
  );
}

function AdsView({ ads }) {
  const activeCount = ads.filter((a) => a.active).length;
  return (
    <section className="panel">
      <div className="toolbar">
        <p>{activeCount} إعلان نشط · 0 موقوف</p>
        <button className="primary">إعلان جديد</button>
      </div>
      <p className="muted">الإعلانات تظهر في بوابة العملاء تلقائياً</p>
      <div className="cards-grid">
        {ads.map((item) => (
          <article className="service-card" key={item.id}>
            <h4>{item.title}</h4>
            <p>{item.status}</p>
            <p>{item.audience}</p>
            <p>{item.body}</p>
            <small>أُنشئ: {item.createdAt}</small>
            <small>ينتهي: {item.expiresAt}</small>
          </article>
        ))}
      </div>
    </section>
  );
}

function ReportsView({ report, currency, onCurrency }) {
  return (
    <section className="panel">
      <h3>التقارير المالية</h3>
      <div className="switcher report-switcher">
        <button className={currency === 'IQD' ? 'active' : ''} onClick={() => onCurrency('IQD')}>د.ع</button>
        <button className={currency === 'USD' ? 'active' : ''} onClick={() => onCurrency('USD')}>$</button>
      </div>

      <section className="cards-4 compact-gap">
        <article><strong>{iqd(report.totalRevenue)}</strong><span>إجمالي الإيرادات</span></article>
        <article><strong>{iqd(report.avgInvoice)}</strong><span>متوسط الفاتورة</span></article>
        <article><strong>{report.invoicesCount}</strong><span>إجمالي الفواتير</span></article>
        <article><strong>{report.sessionsCount}</strong><span>إجمالي الجلسات</span></article>
        <article><strong>{report.activeClients}</strong><span>العملاء النشطون</span></article>
        <article><strong>{report.completedClients}</strong><span>العملاء المكتملون</span></article>
      </section>

      <div className="three-col">
        <article className="service-card">
          <h4>الإيرادات الشهرية (دينار عراقي)</h4>
          {report.monthlyRevenue.map((m) => <div className="line" key={m.month}><span>{m.month}</span><span>{Number(m.value).toLocaleString('ar-IQ')}</span></div>)}
        </article>
        <article className="service-card">
          <h4>الجلسات الشهرية</h4>
          {report.monthlySessions.map((m) => <div className="line" key={m.month}><span>{m.month}</span><span>{m.value}</span></div>)}
        </article>
        <article className="service-card">
          <h4>توزيع الإيرادات حسب الخدمة</h4>
          {report.serviceDistribution.map((s) => <div className="line" key={s.name}><span>{s.name}</span><span>{iqd(s.value)}</span></div>)}
        </article>
      </div>

      <article className="service-card">
        <h4>إدارة سعر الصرف</h4>
        <p className="muted">كل فاتورة تحتفظ بسعرها التاريخي — التغيير لا يؤثر على الفواتير القديمة</p>
        <div className="row-actions">
          <button className="mini">تغيير السعر</button>
          <strong>{Number(report.usdRate).toLocaleString('ar-IQ')} دينار / دولار</strong>
        </div>
      </article>
    </section>
  );
}

function PortalView() {
  return (
    <section className="panel portal">
      <p className="muted">LUXURY CLIENT ACCESS</p>
      <h3>بوابة العملاء</h3>
      <p>سجّل دخولك لمتابعة جلساتك وعروضك</p>
      <div className="portal-form">
        <input placeholder="رقم الهاتف" />
        <input placeholder="رمز الدخول" />
        <button className="primary">دخول فاخر إلى حسابي</button>
      </div>
      <small>رمز الدخول مطبوع على إيصالك الورقي</small>
      <small>جميع الحقوق محفوظة</small>
    </section>
  );
}

function SettingsView({ currency, headerMode, onCurrency, onHeaderMode }) {
  const colors = ['#C9A84C', '#4E9AF1', '#18A999', '#EF7D57', '#8B7CF6', '#B9915E'];
  const labels = ['ذهبي كلاسيكي', 'طبي أزرق', 'نعناع هادئ', 'غروب دافئ', 'بنفسجي ملكي', 'ترابي فاخر'];
  return (
    <section className="panel">
      <p>هوية المشروع: سي روز</p>
      <div className="row-actions">
        <button className="mini">تعديل هوية المشروع</button>
        <button className="mini">تعديل هوية بوابة العملاء</button>
      </div>

      <h4>خيارات جاهزة لهوية المشروع</h4>
      <div className="cards-grid two">
        {colors.map((c, i) => (
          <article className="coupon-card" key={c}>
            <p>{labels[i]}</p>
            <strong>{c}</strong>
          </article>
        ))}
      </div>

      <h4>اللون الأساسي للمشروع</h4>
      <div className="settings-grid">
        <label>اللون الأساسي
          <input value="#c9a84c" readOnly />
        </label>
        <label>تعديل حر (HEX)
          <input value="#c9a84c" readOnly />
        </label>
      </div>

      <p className="muted">هذا اللون يخص هوية المشروع داخل النظام: شارة/رمز المشروع والعناصر الأساسية المرتبطة به.</p>

      <h4>إعداد طابعة ESC/POS المباشر</h4>
      <p className="muted">نسخة الويب</p>
      <p className="muted">الطباعة المباشرة ESC/POS تعمل فقط داخل نسخة سطح المكتب EXE. في المتصفح لا يمكن الوصول إلى USB/LAN المباشر.</p>

      <div className="settings-grid">
        <label>العملة<select value={currency} onChange={(e) => onCurrency(e.target.value)}><option value="IQD">د.ع</option><option value="USD">$</option></select></label>
        <label>الهيدر<select value={headerMode} onChange={(e) => onHeaderMode(e.target.value)}><option value="قياسي">قياسي</option><option value="مضغوط">مضغوط</option></select></label>
      </div>
    </section>
  );
}

function DoctorsView({ doctors }) {
  return (
    <section className="panel">
      <div className="toolbar">
        <p>{doctors.length} حساب طبيب</p>
        <button className="primary">إضافة طبيب</button>
      </div>
      <div className="cards-grid two">
        {doctors.map((item) => (
          <article className="service-card" key={item.id}>
            <h4>{item.name}</h4>
            <p>{item.drCode}</p>
            <p>كود الدخول: {item.loginCode}</p>
            <div className="row-actions">
              <span>{item.active ? 'نشط' : 'متوقف'}</span>
              <span>{item.canAddSession ? 'جلسات' : ''}</span>
              <span>{item.canAddCoupon ? 'خصومات' : ''}</span>
            </div>
          </article>
        ))}
      </div>
    </section>
  );
}

function UsersView({ systemUsers }) {
  const [showPasswords, setShowPasswords] = useState(false);
  return (
    <section className="panel">
      <div className="toolbar">
        <button className="mini" onClick={() => setShowPasswords((v) => !v)}>{showPasswords ? 'إخفاء كلمات المرور' : 'إظهار كلمات المرور'}</button>
        <button className="primary">إضافة مستخدم</button>
      </div>
      <div className="cards-grid">
        {systemUsers.map((item) => (
          <article className="service-card" key={item.id}>
            <h4>{item.name}</h4>
            <p>{item.username}</p>
            <p>كلمة المرور: {showPasswords ? item.password : '••••••'}</p>
            <p>{item.role}</p>
            <div className="chips-wrap">
              {Array.isArray(item.allowedPages) ? item.allowedPages.map((page) => <span className="chip-tag" key={page}>{page}</span>) : <span>{item.allowedPages}</span>}
            </div>
          </article>
        ))}
      </div>
    </section>
  );
}

function Dashboard({ projectId, username, onLogout }) {
  const project = projects.find((p) => p.id === projectId);
  const signedUser = users.find((u) => u.username === username);
  const [activeTab, setActiveTab] = useState('الرئيسية');
  const [currency, setCurrency] = useState(() => localStorage.getItem(STORAGE_KEYS.currency) || 'IQD');
  const [headerMode, setHeaderMode] = useState(() => localStorage.getItem(STORAGE_KEYS.headerMode) || 'قياسي');
  const [syncAt] = useState(todayAr);

  const [clients] = useState(() => readArray(STORAGE_KEYS.clients, initialData.clients, 2));
  const [invoices] = useState(() => readArray(STORAGE_KEYS.invoices, initialData.invoices, 5));
  const [sessions] = useState(() => readArray(STORAGE_KEYS.sessions, initialData.sessions, 8));
  const [services] = useState(() => readArray(STORAGE_KEYS.services, initialData.services, 6));
  const [coupons] = useState(() => readArray(STORAGE_KEYS.coupons, initialData.coupons, 2));
  const [ads] = useState(() => readArray(STORAGE_KEYS.ads, initialData.ads, 2));
  const [doctors] = useState(() => readArray(STORAGE_KEYS.doctors, initialData.doctors, 2));
  const [systemUsers] = useState(() => readArray(STORAGE_KEYS.systemUsers, initialData.systemUsers, 3));
  const report = initialData.report;

  function renderTab() {
    if (activeTab === 'الرئيسية') return <HomeView clients={clients} invoices={invoices} sessions={sessions} />;
    if (activeTab === 'العملاء') return <ClientsView clients={clients} />;
    if (activeTab === 'الفواتير') return <InvoicesView invoices={invoices} />;
    if (activeTab === 'الجلسات') return <SessionsView sessions={sessions} />;
    if (activeTab === 'الخدمات') return <ServicesView services={services} />;
    if (activeTab === 'الكوبونات') return <CouponsView coupons={coupons} />;
    if (activeTab === 'الإعلانات') return <AdsView ads={ads} />;
    if (activeTab === 'التقارير') return <ReportsView report={report} currency={currency} onCurrency={(next) => { setCurrency(next); localStorage.setItem(STORAGE_KEYS.currency, next); }} />;
    if (activeTab === 'بوابة العملاء') return <PortalView />;
    if (activeTab === 'الإعدادات') return <SettingsView currency={currency} headerMode={headerMode} onCurrency={(next) => { setCurrency(next); localStorage.setItem(STORAGE_KEYS.currency, next); }} onHeaderMode={(next) => { setHeaderMode(next); localStorage.setItem(STORAGE_KEYS.headerMode, next); }} />;
    if (activeTab === 'الأطباء') return <DoctorsView doctors={doctors} />;
    if (activeTab === 'المستخدمون') return <UsersView systemUsers={systemUsers} />;
    return <div />;
  }

  return (
    <div className="dashboard">
      <header className="top-header">
        <div className="brand">
          <div className="logo">س</div>
          <div>
            <h2>{project?.name || 'سي روز'}</h2>
            <p>{project?.description || ''}</p>
          </div>
        </div>

        <div className="header-actions">
          <ConnectionBadge />
          <p>آخر مزامنة سحابية: {syncAt}</p>
          <span>API متصل</span>
          <div className="switcher">
            <button className={currency === 'IQD' ? 'active' : ''} onClick={() => { setCurrency('IQD'); localStorage.setItem(STORAGE_KEYS.currency, 'IQD'); }}>د.ع</button>
            <button className={currency === 'USD' ? 'active' : ''} onClick={() => { setCurrency('USD'); localStorage.setItem(STORAGE_KEYS.currency, 'USD'); }}>$</button>
          </div>
          <button className="ghost" onClick={() => { const next = headerMode === 'قياسي' ? 'مضغوط' : 'قياسي'; setHeaderMode(next); localStorage.setItem(STORAGE_KEYS.headerMode, next); }}>الهيدر: {headerMode}</button>
          <div className="user-box">
            <span className="avatar">{(signedUser?.fullName || 'أ').charAt(0)}</span>
            <span>{signedUser?.fullName || username}</span>
            <button className="logout" onClick={onLogout}>خروج</button>
          </div>
        </div>
      </header>

      <nav className="tabs">
        {TABS.map((tab) => (
          <button key={tab} className={activeTab === tab ? 'tab active' : 'tab'} onClick={() => setActiveTab(tab)}>
            {tab}
          </button>
        ))}
      </nav>

      <main className="content">
        <div className="content-head">
          <h1>
            {activeTab === 'العملاء' ? 'إدارة العملاء' :
              activeTab === 'الجلسات' ? 'الجلسات والمواعيد' :
                activeTab === 'الإعلانات' ? 'الإعلانات والعروض' :
                  activeTab === 'التقارير' ? 'التقارير والحسابات' :
                    activeTab}
          </h1>
          <span>دينار عراقي</span>
        </div>
        {renderTab()}
      </main>
    </div>
  );
}

export default function App() {
  const [projectId, setProjectId] = useState(() => localStorage.getItem(STORAGE_KEYS.projectId) || '');
  const [username, setUsername] = useState(() => localStorage.getItem(STORAGE_KEYS.username) || '');

  function chooseProject(id) {
    setProjectId(id);
    localStorage.setItem(STORAGE_KEYS.projectId, id);
  }

  function login(name) {
    setUsername(name);
    localStorage.setItem(STORAGE_KEYS.username, name);
  }

  function logout() {
    setUsername('');
    localStorage.removeItem(STORAGE_KEYS.username);
  }

  if (!projectId) return <ProjectSelect onChoose={chooseProject} />;
  if (!username) return <Login projectId={projectId} onBack={() => setProjectId('')} onLogin={login} />;
  return <Dashboard projectId={projectId} username={username} onLogout={logout} />;
}
