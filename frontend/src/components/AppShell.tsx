"use client";

import {
  BarChart3, BookOpen, CalendarDays, ClipboardCheck, ClipboardList, GraduationCap, LayoutDashboard, Library, ListChecks,
  LogOut, Menu, MessageSquare, NotebookPen, PenLine, Percent, Send, UserRound, Users, X, type LucideIcon,
} from "lucide-react";
import Image from "next/image";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { useState } from "react";
import { useAuth, useUser } from "@/lib/auth";
import { roleLabel } from "@/lib/format";
import type { Role } from "@/lib/types";
import { cx } from "./ui";

type Item = { href: string; label: string; icon: LucideIcon };

const dashboard = { href: "/dashboard", label: "Dashboard", icon: LayoutDashboard };
const profile = { href: "/profile", label: "Profile", icon: UserRound };

const results = { href: "/results", label: "Quiz Results", icon: BarChart3 };

const menus: Record<Role, Item[]> = {
  STUDENT: [
    dashboard,
    { href: "/lessons", label: "Lessons", icon: BookOpen },
    { href: "/my-quizzes", label: "My Quizzes", icon: ListChecks },
    results,
    { href: "/my-grades", label: "My Grades", icon: GraduationCap },
    profile,
  ],
  TEACHER: [
    dashboard,
    { href: "/my-subjects", label: "My Subjects", icon: GraduationCap },
    { href: "/lessons", label: "My Lessons", icon: BookOpen },
    { href: "/comments", label: "Lesson Comments", icon: MessageSquare },
    { href: "/quizzes", label: "Quiz Management", icon: ListChecks },
    { href: "/essays", label: "Essay Checking", icon: PenLine },
    results,
    { href: "/class-records", label: "Class Records", icon: NotebookPen },
    { href: "/grade-components", label: "Grade Components", icon: Percent },
    { href: "/publish", label: "Publish Grades", icon: Send },
    profile,
  ],
  HEAD_TEACHER: [
    dashboard,
    { href: "/lessons", label: "Lesson Monitoring", icon: ClipboardCheck },
    { href: "/review", label: "Quiz Review", icon: ClipboardList },
    { href: "/subjects", label: "Subjects", icon: Library },
    profile,
  ],
  PRINCIPAL: [
    dashboard,
    { href: "/lessons", label: "Lesson Monitoring", icon: ClipboardCheck },
    { href: "/monitoring", label: "Quiz Monitoring", icon: ClipboardList },
    { href: "/reports", label: "Grade Reports", icon: BarChart3 },
    { href: "/head-teachers", label: "Head Teachers", icon: Users },
    { href: "/school-years", label: "School Year", icon: CalendarDays },
    profile,
  ],
};

export function AppShell({ children }: { children: React.ReactNode }) {
  const user = useUser();
  const { logout } = useAuth();
  const pathname = usePathname();
  const [open, setOpen] = useState(false);

  // A student's subject page belongs to the Dashboard entry.
  const active = (href: string) =>
    pathname === href ||
    pathname.startsWith(`${href}/`) ||
    (href === "/dashboard" && user.role === "STUDENT" && pathname.startsWith("/subjects/")) ||
    (href === "/my-quizzes" && pathname.startsWith("/attempts/")) ||
    // Quiz pages sit under each staff role's own menu entry.
    (pathname.startsWith("/quizzes") && ["/review", "/monitoring"].includes(href));

  const sidebar = (
    <div className="flex h-full flex-col bg-brand-900 text-brand-100">
      <div className="flex items-center gap-3 px-5 py-5">
        <Image src="/tavhs-logo.png" alt="" width={44} height={44} className="rounded-full bg-white" />
        <div className="leading-tight">
          <p className="font-semibold text-white">TAVHS</p>
          <p className="text-xs text-brand-200">Learning Management System</p>
        </div>
      </div>

      <nav className="flex-1 space-y-1 overflow-y-auto px-3 py-2">
        {menus[user.role].map(({ href, label, icon: Icon }) => (
          <Link
            key={href}
            href={href}
            onClick={() => setOpen(false)}
            aria-current={active(href) ? "page" : undefined}
            className={cx(
              "flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition",
              active(href) ? "bg-white/10 text-white" : "hover:bg-white/5 hover:text-white",
            )}
          >
            <Icon className={cx("size-5", active(href) && "text-gold-400")} />
            {label}
          </Link>
        ))}
      </nav>

      <div className="border-t border-white/10 p-3">
        <div className="flex items-center gap-3 px-2 py-2">
          <div className="flex size-9 shrink-0 items-center justify-center rounded-full bg-gold-400 text-sm font-semibold text-brand-950">
            {user.first_name[0]}
            {user.last_name[0]}
          </div>
          <div className="min-w-0 leading-tight">
            <p className="truncate text-sm font-medium text-white">{user.full_name}</p>
            <p className="truncate text-xs text-brand-200">{roleLabel[user.role]}</p>
          </div>
        </div>
        <button
          type="button"
          onClick={logout}
          className="mt-1 flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-white/5 hover:text-white"
        >
          <LogOut className="size-4" /> Log out
        </button>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen lg:pl-64">
      <aside className="fixed inset-y-0 left-0 hidden w-64 lg:block">{sidebar}</aside>

      {open && (
        <div className="fixed inset-0 z-40 lg:hidden">
          <button type="button" aria-label="Close menu" className="absolute inset-0 bg-slate-900/50" onClick={() => setOpen(false)} />
          <aside className="absolute inset-y-0 left-0 w-64">{sidebar}</aside>
          <button type="button" aria-label="Close menu" onClick={() => setOpen(false)} className="absolute left-[17rem] top-4 text-white">
            <X className="size-6" />
          </button>
        </div>
      )}

      <header className="sticky top-0 z-30 flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-3 lg:hidden">
        <button type="button" aria-label="Open menu" onClick={() => setOpen(true)} className="rounded-md p-1.5 hover:bg-slate-100">
          <Menu className="size-6" />
        </button>
        <span className="font-semibold">TAVHS Learning Management System</span>
      </header>

      <main className="mx-auto max-w-6xl px-4 py-6 sm:px-8 sm:py-8">{children}</main>
    </div>
  );
}
