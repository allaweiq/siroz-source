import { useEffect, useState } from 'react';

export default function ConnectionBadge() {
  const [online, setOnline] = useState(navigator.onLine);

  useEffect(() => {
    const goOnline = () => setOnline(true);
    const goOffline = () => setOnline(false);

    window.addEventListener('online', goOnline);
    window.addEventListener('offline', goOffline);

    return () => {
      window.removeEventListener('online', goOnline);
      window.removeEventListener('offline', goOffline);
    };
  }, []);

  return (
    <div className={`connection-badge ${online ? 'online' : 'offline'}`}>
      <span className="dot" />
      <span>{online ? 'متصل' : 'أوفلاين'}</span>
    </div>
  );
}
