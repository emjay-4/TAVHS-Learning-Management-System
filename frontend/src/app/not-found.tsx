import Link from "next/link";

export default function NotFound() {
  return (
    <div className="flex min-h-screen flex-col items-center justify-center gap-3 text-center">
      <p className="text-5xl font-semibold text-brand-700">404</p>
      <p className="text-slate-600">That page does not exist.</p>
      <Link href="/dashboard" className="font-medium text-brand-700 underline">
        Go to the dashboard
      </Link>
    </div>
  );
}
