// ====================================================================
// CHESS-ENGINE.JS - Mesin Aturan Catur Penuh + Parser/Generator FEN
// Mendukung Rokade, En Passant, Promosi, Skakmat, Pat, 50-Move,
// Materi Tidak Cukup, Pengulangan 3 Kali, dan Notasi SAN.
// ====================================================================

(function(global) {
  'use strict';

  const START_FEN = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';
  const FILES = 'abcdefgh';
  const START_COUNTS = { wP: 8, wN: 2, wB: 2, wR: 2, wQ: 1, wK: 1, bP: 8, bN: 2, bB: 2, bR: 2, bQ: 1, bK: 1 };
  const PIECE_ORDER = ['Q', 'R', 'B', 'N', 'P'];
  const PIECE_VALUES = { P: 1, N: 3, B: 3, R: 5, Q: 9, K: 0 };

  function sqToAlgebraic(sq) {
    if (sq < 0 || sq > 63) return '-';
    return FILES[sq % 8] + String(8 - Math.floor(sq / 8));
  }

  function algebraicToSq(str) {
    if (!str || str === '-' || str.length !== 2) return -1;
    const f = FILES.indexOf(str[0]);
    const r = 8 - parseInt(str[1], 10);
    if (f < 0 || f > 7 || r < 0 || r > 7) return -1;
    return r * 8 + f;
  }

  function fenCharToPiece(ch) {
    const isWhite = ch === ch.toUpperCase();
    const type = ch.toUpperCase();
    if (!'PNBRQK'.includes(type)) return null;
    return (isWhite ? 'w' : 'b') + type;
  }

  function pieceToFenChar(piece) {
    if (!piece) return '';
    return piece[0] === 'w' ? piece[1] : piece[1].toLowerCase();
  }

  class ChessEngine {
    constructor(fen) {
      this.reset(fen || START_FEN);
    }

    reset(fen) {
      this.board = new Array(64).fill(null);
      this.turn = 'w';
      this.castling = { wK: true, wQ: true, bK: true, bQ: true };
      this.epSquare = -1;
      this.halfmoveClock = 0;
      this.fullmoveNumber = 1;
      this.history = [];
      this.positionCounts = {};
      this.lastMove = null;
      this.loadFEN(fen || START_FEN, true);
    }

    loadFEN(fen, resetHistory) {
      const parts = String(fen || START_FEN).trim().split(/\s+/);
      if (parts.length < 4) return false;
      const rows = parts[0].split('/');
      if (rows.length !== 8) return false;

      const board = new Array(64).fill(null);
      for (let r = 0; r < 8; r++) {
        let c = 0;
        for (const ch of rows[r]) {
          if (ch >= '1' && ch <= '8') {
            c += parseInt(ch, 10);
          } else {
            const p = fenCharToPiece(ch);
            if (!p || c > 7) return false;
            board[r * 8 + c] = p;
            c++;
          }
        }
        if (c !== 8) return false;
      }

      this.board = board;
      this.turn = parts[1] === 'b' ? 'b' : 'w';
      const cast = parts[2] || '-';
      this.castling = {
        wK: cast.includes('K'),
        wQ: cast.includes('Q'),
        bK: cast.includes('k'),
        bQ: cast.includes('q')
      };
      this.epSquare = algebraicToSq(parts[3]);
      this.halfmoveClock = parseInt(parts[4], 10) || 0;
      this.fullmoveNumber = parseInt(parts[5], 10) || 1;

      if (resetHistory) {
        this.history = [];
        this.positionCounts = {};
        const key = this.getPositionKey();
        this.positionCounts[key] = 1;
        this.lastMove = null;
      }
      return true;
    }

    getPositionKey() {
      let rows = [];
      for (let r = 0; r < 8; r++) {
        let empty = 0;
        let line = '';
        for (let c = 0; c < 8; c++) {
          const p = this.board[r * 8 + c];
          if (!p) {
            empty++;
          } else {
            if (empty) { line += empty; empty = 0; }
            line += pieceToFenChar(p);
          }
        }
        if (empty) line += empty;
        rows.push(line);
      }
      const cast = (this.castling.wK ? 'K' : '') + (this.castling.wQ ? 'Q' : '') +
                   (this.castling.bK ? 'k' : '') + (this.castling.bQ ? 'q' : '') || '-';
      return `${rows.join('/')} ${this.turn} ${cast} ${sqToAlgebraic(this.epSquare)}`;
    }

    toFEN() {
      return `${this.getPositionKey()} ${this.halfmoveClock} ${this.fullmoveNumber}`;
    }

    clone() {
      const copy = new ChessEngine(this.toFEN());
      copy.positionCounts = Object.assign({}, this.positionCounts);
      copy.lastMove = this.lastMove ? Object.assign({}, this.lastMove) : null;
      return copy;
    }

    findKing(color) {
      const target = color + 'K';
      for (let i = 0; i < 64; i++) {
        if (this.board[i] === target) return i;
      }
      return -1;
    }

    isSquareAttacked(sq, byColor) {
      const r = Math.floor(sq / 8);
      const c = sq % 8;

      // Pawn attacks
      const pawnRow = byColor === 'w' ? r + 1 : r - 1;
      if (pawnRow >= 0 && pawnRow < 8) {
        if (c > 0 && this.board[pawnRow * 8 + (c - 1)] === byColor + 'P') return true;
        if (c < 7 && this.board[pawnRow * 8 + (c + 1)] === byColor + 'P') return true;
      }

      // Knight attacks
      const nOff = [[-2,-1],[-2,1],[-1,-2],[-1,2],[1,-2],[1,2],[2,-1],[2,1]];
      for (let i = 0; i < 8; i++) {
        const nr = r + nOff[i][0], nc = c + nOff[i][1];
        if (nr >= 0 && nr < 8 && nc >= 0 && nc < 8 && this.board[nr * 8 + nc] === byColor + 'N') return true;
      }

      // King attacks
      for (let dr = -1; dr <= 1; dr++) {
        for (let dc = -1; dc <= 1; dc++) {
          if (!dr && !dc) continue;
          const kr = r + dr, kc = c + dc;
          if (kr >= 0 && kr < 8 && kc >= 0 && kc < 8 && this.board[kr * 8 + kc] === byColor + 'K') return true;
        }
      }

      // Orthogonals (Rook / Queen)
      const ortho = [[-1,0],[1,0],[0,-1],[0,1]];
      for (let i = 0; i < 4; i++) {
        let nr = r + ortho[i][0], nc = c + ortho[i][1];
        while (nr >= 0 && nr < 8 && nc >= 0 && nc < 8) {
          const p = this.board[nr * 8 + nc];
          if (p) {
            if (p === byColor + 'R' || p === byColor + 'Q') return true;
            break;
          }
          nr += ortho[i][0]; nc += ortho[i][1];
        }
      }

      // Diagonals (Bishop / Queen)
      const diag = [[-1,-1],[-1,1],[1,-1],[1,1]];
      for (let i = 0; i < 4; i++) {
        let nr = r + diag[i][0], nc = c + diag[i][1];
        while (nr >= 0 && nr < 8 && nc >= 0 && nc < 8) {
          const p = this.board[nr * 8 + nc];
          if (p) {
            if (p === byColor + 'B' || p === byColor + 'Q') return true;
            break;
          }
          nr += diag[i][0]; nc += diag[i][1];
        }
      }

      return false;
    }

    inCheck(color) {
      const c = color || this.turn;
      const kingSq = this.findKing(c);
      if (kingSq === -1) return false;
      return this.isSquareAttacked(kingSq, c === 'w' ? 'b' : 'w');
    }

    generatePseudoLegalMoves(fromFilter) {
      const moves = [];
      const color = this.turn;
      const enemy = color === 'w' ? 'b' : 'w';
      const startSq = fromFilter !== undefined ? fromFilter : 0;
      const endSq = fromFilter !== undefined ? fromFilter + 1 : 64;

      for (let sq = startSq; sq < endSq; sq++) {
        const piece = this.board[sq];
        if (!piece || piece[0] !== color) continue;
        const type = piece[1];
        const r = Math.floor(sq / 8);
        const c = sq % 8;

        if (type === 'P') {
          const dir = color === 'w' ? -1 : 1;
          const startRow = color === 'w' ? 6 : 1;
          const promoRow = color === 'w' ? 0 : 7;
          const oneR = r + dir;

          if (oneR >= 0 && oneR < 8) {
            const oneSq = oneR * 8 + c;
            if (!this.board[oneSq]) {
              if (oneR === promoRow) {
                ['Q', 'R', 'B', 'N'].forEach((pr) => moves.push({ from: sq, to: oneSq, piece, promotion: pr }));
              } else {
                moves.push({ from: sq, to: oneSq, piece });
                if (r === startRow) {
                  const twoSq = (r + dir * 2) * 8 + c;
                  if (!this.board[twoSq]) {
                    moves.push({ from: sq, to: twoSq, piece, doublePush: true });
                  }
                }
              }
            }
            for (const dc of [-1, 1]) {
              const tc = c + dc;
              if (tc < 0 || tc > 7) continue;
              const capSq = oneR * 8 + tc;
              const target = this.board[capSq];
              if (target && target[0] === enemy) {
                if (oneR === promoRow) {
                  ['Q', 'R', 'B', 'N'].forEach((pr) => moves.push({ from: sq, to: capSq, piece, captured: target, promotion: pr }));
                } else {
                  moves.push({ from: sq, to: capSq, piece, captured: target });
                }
              } else if (capSq === this.epSquare) {
                moves.push({ from: sq, to: capSq, piece, captured: enemy + 'P', enPassant: true });
              }
            }
          }
        } else if (type === 'N') {
          const nOff = [[-2,-1],[-2,1],[-1,-2],[-1,2],[1,-2],[1,2],[2,-1],[2,1]];
          for (let i = 0; i < 8; i++) {
            const nr = r + nOff[i][0], nc = c + nOff[i][1];
            if (nr < 0 || nr > 7 || nc < 0 || nc > 7) continue;
            const to = nr * 8 + nc;
            const target = this.board[to];
            if (!target || target[0] === enemy) {
              moves.push({ from: sq, to, piece, captured: target || null });
            }
          }
        } else if (type === 'B' || type === 'R' || type === 'Q') {
          const dirs = type === 'B'
            ? [[-1,-1],[-1,1],[1,-1],[1,1]]
            : type === 'R'
              ? [[-1,0],[1,0],[0,-1],[0,1]]
              : [[-1,-1],[-1,1],[1,-1],[1,1],[-1,0],[1,0],[0,-1],[0,1]];
          for (let i = 0; i < dirs.length; i++) {
            let nr = r + dirs[i][0], nc = c + dirs[i][1];
            while (nr >= 0 && nr < 8 && nc >= 0 && nc < 8) {
              const to = nr * 8 + nc;
              const target = this.board[to];
              if (!target) {
                moves.push({ from: sq, to, piece });
              } else {
                if (target[0] === enemy) {
                  moves.push({ from: sq, to, piece, captured: target });
                }
                break;
              }
              nr += dirs[i][0]; nc += dirs[i][1];
            }
          }
        } else if (type === 'K') {
          for (let dr = -1; dr <= 1; dr++) {
            for (let dc = -1; dc <= 1; dc++) {
              if (!dr && !dc) continue;
              const nr = r + dr, nc = c + dc;
              if (nr < 0 || nr > 7 || nc < 0 || nc > 7) continue;
              const to = nr * 8 + nc;
              const target = this.board[to];
              if (!target || target[0] === enemy) {
                moves.push({ from: sq, to, piece, captured: target || null });
              }
            }
          }
          // Castling checks
          const homeRow = color === 'w' ? 7 : 0;
          const kHome = homeRow * 8 + 4;
          if (sq === kHome && !this.isSquareAttacked(kHome, enemy)) {
            if (this.castling[color + 'K'] &&
                this.board[homeRow * 8 + 7] === color + 'R' &&
                !this.board[homeRow * 8 + 5] &&
                !this.board[homeRow * 8 + 6] &&
                !this.isSquareAttacked(homeRow * 8 + 5, enemy) &&
                !this.isSquareAttacked(homeRow * 8 + 6, enemy)) {
              moves.push({ from: sq, to: homeRow * 8 + 6, piece, castle: 'K' });
            }
            if (this.castling[color + 'Q'] &&
                this.board[homeRow * 8 + 0] === color + 'R' &&
                !this.board[homeRow * 8 + 1] &&
                !this.board[homeRow * 8 + 2] &&
                !this.board[homeRow * 8 + 3] &&
                !this.isSquareAttacked(homeRow * 8 + 3, enemy) &&
                !this.isSquareAttacked(homeRow * 8 + 2, enemy)) {
              moves.push({ from: sq, to: homeRow * 8 + 2, piece, castle: 'Q' });
            }
          }
        }
      }
      return moves;
    }

    _applyRaw(move) {
      const saved = {
        fromPiece: this.board[move.from],
        toPiece: this.board[move.to],
        epCapturedSq: -1,
        epCapturedPiece: null,
        rookFrom: -1,
        rookTo: -1,
        turn: this.turn,
        castling: Object.assign({}, this.castling),
        epSquare: this.epSquare,
        halfmoveClock: this.halfmoveClock,
        fullmoveNumber: this.fullmoveNumber
      };

      const color = move.piece[0];
      this.board[move.from] = null;
      this.board[move.to] = move.promotion ? color + move.promotion : move.piece;

      if (move.enPassant) {
        const capSq = color === 'w' ? move.to + 8 : move.to - 8;
        saved.epCapturedSq = capSq;
        saved.epCapturedPiece = this.board[capSq];
        this.board[capSq] = null;
      }

      if (move.castle) {
        const row = color === 'w' ? 7 : 0;
        if (move.castle === 'K') {
          saved.rookFrom = row * 8 + 7;
          saved.rookTo = row * 8 + 5;
        } else {
          saved.rookFrom = row * 8 + 0;
          saved.rookTo = row * 8 + 3;
        }
        this.board[saved.rookTo] = this.board[saved.rookFrom];
        this.board[saved.rookFrom] = null;
      }

      // Update castling rights
      if (move.piece === 'wK') { this.castling.wK = false; this.castling.wQ = false; }
      if (move.piece === 'bK') { this.castling.bK = false; this.castling.bQ = false; }
      if (move.from === 63 || move.to === 63) this.castling.wK = false;
      if (move.from === 56 || move.to === 56) this.castling.wQ = false;
      if (move.from === 7 || move.to === 7) this.castling.bK = false;
      if (move.from === 0 || move.to === 0) this.castling.bQ = false;

      // Update en passant square
      if (move.doublePush) {
        this.epSquare = color === 'w' ? move.to + 8 : move.to - 8;
      } else {
        this.epSquare = -1;
      }

      if (move.piece[1] === 'P' || move.captured) {
        this.halfmoveClock = 0;
      } else {
        this.halfmoveClock++;
      }

      if (this.turn === 'b') this.fullmoveNumber++;
      this.turn = this.turn === 'w' ? 'b' : 'w';
      return saved;
    }

    _undoRaw(move, saved) {
      this.turn = saved.turn;
      this.castling = saved.castling;
      this.epSquare = saved.epSquare;
      this.halfmoveClock = saved.halfmoveClock;
      this.fullmoveNumber = saved.fullmoveNumber;

      this.board[move.from] = saved.fromPiece;
      this.board[move.to] = saved.toPiece;

      if (saved.epCapturedSq !== -1) {
        this.board[saved.epCapturedSq] = saved.epCapturedPiece;
      }
      if (saved.rookFrom !== -1) {
        this.board[saved.rookFrom] = this.board[saved.rookTo];
        this.board[saved.rookTo] = null;
      }
    }

    getLegalMoves(fromFilter) {
      const color = this.turn;
      const pseudo = this.generatePseudoLegalMoves(fromFilter);
      const legal = [];
      for (let i = 0; i < pseudo.length; i++) {
        const m = pseudo[i];
        const saved = this._applyRaw(m);
        if (!this.inCheck(color)) {
          legal.push(m);
        }
        this._undoRaw(m, saved);
      }
      return legal;
    }

    _buildSAN(move, allLegal) {
      if (move.castle === 'K') return 'O-O';
      if (move.castle === 'Q') return 'O-O-O';

      const type = move.piece[1];
      let san = '';
      if (type === 'P') {
        if (move.captured) san += FILES[move.from % 8] + 'x';
        san += sqToAlgebraic(move.to);
        if (move.promotion) san += '=' + move.promotion;
      } else {
        san += type;
        const others = allLegal.filter((m) => m.from !== move.from && m.to === move.to && m.piece === move.piece);
        if (others.length > 0) {
          const sameFile = others.some((m) => (m.from % 8) === (move.from % 8));
          const sameRank = others.some((m) => Math.floor(m.from / 8) === Math.floor(move.from / 8));
          if (!sameFile) san += FILES[move.from % 8];
          else if (!sameRank) san += String(8 - Math.floor(move.from / 8));
          else san += sqToAlgebraic(move.from);
        }
        if (move.captured) san += 'x';
        san += sqToAlgebraic(move.to);
      }
      return san;
    }

    makeMove(from, to, promotion) {
      const allLegal = this.getLegalMoves();
      const promoUpper = promotion ? String(promotion).toUpperCase() : null;
      const match = allLegal.find((m) =>
        m.from === from && m.to === to && (!m.promotion || m.promotion === (promoUpper || 'Q'))
      );
      if (!match) return null;

      const prevFen = this.toFEN();
      const prevLastMove = this.lastMove;
      let san = this._buildSAN(match, allLegal);

      this._applyRaw(match);

      const oppInCheck = this.inCheck(this.turn);
      const oppHasMoves = this.getLegalMoves().length > 0;
      if (oppInCheck) {
        san += oppHasMoves ? '+' : '#';
      }

      const posKey = this.getPositionKey();
      this.positionCounts[posKey] = (this.positionCounts[posKey] || 0) + 1;

      const record = {
        from: match.from,
        to: match.to,
        piece: match.piece,
        captured: match.captured || null,
        promotion: match.promotion || null,
        castle: match.castle || null,
        enPassant: Boolean(match.enPassant),
        san,
        check: oppInCheck,
        prevFen,
        prevLastMove,
        posKey
      };
      this.history.push(record);
      this.lastMove = { from: match.from, to: match.to, san };
      return record;
    }

    undoMove() {
      if (!this.history.length) return null;
      const rec = this.history.pop();
      if (this.positionCounts[rec.posKey] > 0) {
        this.positionCounts[rec.posKey]--;
        if (this.positionCounts[rec.posKey] === 0) delete this.positionCounts[rec.posKey];
      }
      this.loadFEN(rec.prevFen, false);
      this.lastMove = rec.prevLastMove || null;
      return rec;
    }

    isInsufficientMaterial() {
      const pieces = [];
      for (let i = 0; i < 64; i++) {
        const p = this.board[i];
        if (!p || p[1] === 'K') continue;
        pieces.push({ p, sq: i });
      }
      if (pieces.length === 0) return true;
      if (pieces.length === 1) {
        const t = pieces[0].p[1];
        return t === 'B' || t === 'N';
      }
      if (pieces.length === 2) {
        const a = pieces[0], b = pieces[1];
        if (a.p[1] === 'B' && b.p[1] === 'B' && a.p[0] !== b.p[0]) {
          const colorA = (Math.floor(a.sq / 8) + (a.sq % 8)) % 2;
          const colorB = (Math.floor(b.sq / 8) + (b.sq % 8)) % 2;
          return colorA === colorB;
        }
      }
      return false;
    }

    getGameStatus() {
      const legal = this.getLegalMoves();
      const checked = this.inCheck(this.turn);
      if (legal.length === 0) {
        if (checked) {
          return {
            over: true,
            winner: this.turn === 'w' ? 'b' : 'w',
            reason: 'checkmate'
          };
        }
        return { over: true, winner: 'draw', reason: 'stalemate' };
      }
      if (this.isInsufficientMaterial()) {
        return { over: true, winner: 'draw', reason: 'insufficient' };
      }
      if (this.halfmoveClock >= 100) {
        return { over: true, winner: 'draw', reason: 'fifty_move' };
      }
      const posKey = this.getPositionKey();
      if ((this.positionCounts[posKey] || 0) >= 3) {
        return { over: true, winner: 'draw', reason: 'threefold' };
      }
      return { over: false, winner: null, reason: null, inCheck: checked };
    }

    getCapturedPieces() {
      const onBoard = {};
      for (let i = 0; i < 64; i++) {
        const p = this.board[i];
        if (p) onBoard[p] = (onBoard[p] || 0) + 1;
      }
      const capturedByWhite = []; // black pieces missing
      const capturedByBlack = []; // white pieces missing
      let whiteMat = 0, blackMat = 0;

      for (const type of PIECE_ORDER) {
        const wCount = onBoard['w' + type] || 0;
        const bCount = onBoard['b' + type] || 0;
        whiteMat += wCount * PIECE_VALUES[type];
        blackMat += bCount * PIECE_VALUES[type];

        const missingB = Math.max(0, START_COUNTS['b' + type] - bCount);
        const missingW = Math.max(0, START_COUNTS['w' + type] - wCount);
        for (let i = 0; i < missingB; i++) capturedByWhite.push('b' + type);
        for (let i = 0; i < missingW; i++) capturedByBlack.push('w' + type);
      }

      return {
        byWhite: capturedByWhite,
        byBlack: capturedByBlack,
        advantage: whiteMat - blackMat
      };
    }
  }

  ChessEngine.START_FEN = START_FEN;
  ChessEngine.sqToAlgebraic = sqToAlgebraic;
  ChessEngine.algebraicToSq = algebraicToSq;

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = ChessEngine;
  }
  global.ChessEngine = ChessEngine;
})(typeof window !== 'undefined' ? window : globalThis);
