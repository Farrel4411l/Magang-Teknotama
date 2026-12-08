-- ====================================================================
-- SUPABASE SCHEMA UNTUK UNDERCOVER ONLINE MULTIPLAYER (ROOM KODE 6 DIGIT)
-- TeknoGame Portal - travelista-game
-- ====================================================================

CREATE TABLE IF NOT EXISTS undercover_rooms (
  room_code TEXT PRIMARY KEY,
  status TEXT NOT NULL DEFAULT 'lobby' CHECK (status IN ('lobby', 'playing', 'finished')),
  game_state JSONB NOT NULL DEFAULT '{}'::jsonb,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_undercover_rooms_updated_at ON undercover_rooms(updated_at);
CREATE INDEX IF NOT EXISTS idx_undercover_rooms_status ON undercover_rooms(status);

ALTER TABLE undercover_rooms ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "Anon Select Undercover Rooms" ON undercover_rooms;
CREATE POLICY "Anon Select Undercover Rooms" ON undercover_rooms
  FOR SELECT TO anon, authenticated
  USING (true);

DROP POLICY IF EXISTS "Anon Insert Undercover Rooms" ON undercover_rooms;
CREATE POLICY "Anon Insert Undercover Rooms" ON undercover_rooms
  FOR INSERT TO anon, authenticated
  WITH CHECK (true);

DROP POLICY IF EXISTS "Anon Update Undercover Rooms" ON undercover_rooms;
CREATE POLICY "Anon Update Undercover Rooms" ON undercover_rooms
  FOR UPDATE TO anon, authenticated
  USING (true)
  WITH CHECK (true);

DROP POLICY IF EXISTS "Anon Delete Undercover Rooms" ON undercover_rooms;
CREATE POLICY "Anon Delete Undercover Rooms" ON undercover_rooms
  FOR DELETE TO anon, authenticated
  USING (true);

DO $$
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM pg_publication_tables
    WHERE pubname = 'supabase_realtime' AND tablename = 'undercover_rooms'
  ) THEN
    ALTER PUBLICATION supabase_realtime ADD TABLE undercover_rooms;
  END IF;
END $$;
