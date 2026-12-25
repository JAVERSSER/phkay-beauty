"use client";

import { useEffect, useSyncExternalStore } from "react";

// The Telegram user never changes while the app is open, so there is nothing
// to subscribe to. On the server there is no Telegram, so the user is null.
const subscribe = () => () => {};
const getUser = () => window.Telegram?.WebApp.initDataUnsafe.user ?? null;
const getServerUser = () => null;

export default function Home() {
  const user = useSyncExternalStore(subscribe, getUser, getServerUser);

  useEffect(() => {
    const telegram = window.Telegram?.WebApp;

    if (!telegram) return;

    telegram.ready();
    telegram.expand();

    // Full screen needs Telegram 8.0 or newer. Older apps stay expanded.
    if (telegram.isVersionAtLeast("8.0") && !telegram.isFullscreen) {
      telegram.requestFullscreen();
    }
  }, []);

  return (
    <main className="p-6">
      <h1 className="text-2xl font-bold">Phkay Beauty</h1>

      {user ? (
        <div>
          <p>Welcome, {user.first_name}!</p>
          <p>Telegram ID: {user.id}</p>
        </div>
      ) : (
        <p>Open this application in Telegram.</p>
      )}
    </main>
  );
}
