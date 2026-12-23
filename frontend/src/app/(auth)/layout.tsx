"use client";

import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { AuthLayout } from "@/components/AuthLayout";
import { Alert } from "@/components/ui";
import { useAuth } from "@/lib/auth";

export default function Layout({ children }: { children: React.ReactNode }) {
  const { user, error } = useAuth();
  const router = useRouter();

  useEffect(() => {
    if (user) router.replace(user.role === "TEACHER" && window.location.pathname === "/register" ? "/my-subjects" : "/dashboard");
  }, [user, router]);

  return (
    <AuthLayout>
      {error && (
        <div className="mb-4">
          <Alert>{error}</Alert>
        </div>
      )}
      {children}
    </AuthLayout>
  );
}
