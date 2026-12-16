-- ====================================================================
-- SUPABASE SCHEMA UNTUK TEKNO CHESS ONLINE MULTIPLAYER (ROOM 6 DIGIT)
-- TeknoGame Portal - PT Teknotama Prakarsa Mulia
-- ====================================================================

CREATE TABLE IF NOT EXISTS chess_rooms (
  room_code TEXT PRIMARY KEY,
  status TEXT NOT NULL DEFAULT 'lobby' CHECK (status IN ('lobby', 'playing', 'finished')),
  game_state JSONB NOT NULL DEFAULT '{}'::jsonb,
  updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_chess_rooms_updated_at ON chess_rooms(updated_at);
CREATE INDEX IF NOT EXISTS idx_chess_rooms_status ON chess_rooms(status);

ALTER TABLE chess_rooms ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "Anon Select Chess Rooms" ON chess_rooms;
CREATE POLICY "Anon Select Chess Rooms" ON chess_rooms
  FOR SELECT TO anon, authenticated
  USING (true);

DROP POLICY IF EXISTS "Anon Insert Chess Rooms" ON chess_rooms;
CREATE POLICY "Anon Insert Chess Rooms" ON chess_rooms
  FOR INSERT TO anon, authenticated
  WITH CHECK (true);

DROP POLICY IF EXISTS "Anon Update Chess Rooms" ON chess_rooms;
CREATE POLICY "Anon Update Chess Rooms" ON chess_rooms
  FOR UPDATE TO anon, authenticated
  USING (true)
  WITH CHECK (true);

DROP POLICY IF EXISTS "Anon Delete Chess Rooms" ON chess_rooms;
CREATE POLICY "Anon Delete Chess Rooms" ON chess_rooms
  FOR DELETE TO anon, authenticated
  USING (true);

DO $$
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM pg_publication_tables
    WHERE pubname = 'supabase_realtime' AND tablename = 'chess_rooms'
  ) THEN
    ALTER PUBLICATION supabase_realtime ADD TABLE chess_rooms;
  END IF;
END $$;
