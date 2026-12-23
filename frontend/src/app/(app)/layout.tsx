"use client";

import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { AppShell } from "@/components/AppShell";
import { Alert, Spinner } from "@/components/ui";
import { useAuth } from "@/lib/auth";

export default function Layout({ children }: { children: React.ReactNode }) {
  const { user, loading, error } = useAuth();
  const router = useRouter();

  useEffect(() => {
    if (!loading && !user && !error) router.replace("/login");
  }, [loading, user, error, router]);

  if (error) {
    return (
      <div className="mx-auto max-w-md px-4 py-16">
        <Alert>{error}</Alert>
      </div>
    );
  }
  if (!user) return <Spinner />;

  return <AppShell>{children}</AppShell>;
}
